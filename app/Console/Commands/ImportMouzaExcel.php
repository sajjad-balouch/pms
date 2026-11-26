<?php

namespace App\Console\Commands;

use App\Models\District;
use App\Models\Mouza;
use App\Models\MouzaBlock;
use App\Models\MouzaMurabba;
use App\Models\Tehsil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use SimpleXMLElement;
use ZipArchive;

/**
 * Import a killa-number Excel (.xlsx) into a mouza's land records.
 *
 * Expected columns: A = "block/murabba" (e.g. 232/16), B = killa number,
 * C = latitude, D = longitude (only on the one anchor killa row).
 *
 *   php artisan mouza:import "D:/killa numbers mianwali.xlsx" \
 *       --district="Rahim Yar Khan" --tehsil="Khanpur" --mouza="Chak 123"
 */
class ImportMouzaExcel extends Command
{
    protected $signature = 'mouza:import {file : Path to the .xlsx file}
        {--district= : District name}
        {--tehsil= : Tehsil name}
        {--mouza= : Mouza name}
        {--province=Punjab : Province}';

    protected $description = 'Import a killa-number Excel into a mouza (district/tehsil/mouza + blocks + murabbas)';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("File not found: $file");

            return self::FAILURE;
        }
        $districtName = $this->option('district') ?: $this->ask('District name');
        $tehsilName = $this->option('tehsil') ?: $this->ask('Tehsil name');
        $mouzaName = $this->option('mouza') ?: $this->ask('Mouza name');

        $parsed = $this->parse($file);
        if (empty($parsed['blocks'])) {
            $this->error('No block/killa rows found in the sheet.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($parsed, $districtName, $tehsilName, $mouzaName) {
            $district = District::firstOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($districtName)],
                ['name' => $districtName, 'province' => $this->option('province')]
            );
            $tehsil = Tehsil::firstOrCreate(
                ['district_id' => $district->id, 'slug' => \Illuminate\Support\Str::slug($tehsilName)],
                ['name' => $tehsilName]
            );
            $mouza = Mouza::firstOrCreate(
                ['tehsil_id' => $tehsil->id, 'slug' => \Illuminate\Support\Str::slug($mouzaName)],
                ['name' => $mouzaName]
            );

            $anchor = $parsed['anchor'];
            if ($anchor) {
                $mouza->center_lat = $anchor['lat'];
                $mouza->center_lon = $anchor['lon'];
                $mouza->save();
            }

            $sort = 0;
            foreach ($parsed['blocks'] as $blockNo => $murabbas) {
                $isAnchorBlock = $anchor && (string) $anchor['block'] === (string) $blockNo;
                MouzaBlock::updateOrCreate(
                    ['mouza_id' => $mouza->id, 'block_no' => (string) $blockNo],
                    [
                        'sort_order' => $sort++,
                        'anchor_lat' => $isAnchorBlock ? $anchor['lat'] : null,
                        'anchor_lon' => $isAnchorBlock ? $anchor['lon'] : null,
                        'anchor_murabba' => $isAnchorBlock ? $anchor['murabba'] : null,
                        'anchor_killa' => $isAnchorBlock ? $anchor['killa'] : null,
                        'placed' => $isAnchorBlock,
                    ]
                );
                foreach ($murabbas as $murabbaNo => $killas) {
                    MouzaMurabba::updateOrCreate(
                        ['mouza_id' => $mouza->id, 'block_no' => (string) $blockNo, 'murabba_no' => (int) $murabbaNo],
                        ['killas' => array_values($killas)]
                    );
                }
            }

            $this->info("Imported into mouza #{$mouza->id} \"{$mouza->name}\" ({$tehsil->name}, {$district->name}).");
        });

        $blockCount = count($parsed['blocks']);
        $murabbaCount = array_sum(array_map('count', $parsed['blocks']));
        $this->info("Blocks: {$blockCount}, murabbas: {$murabbaCount}.");
        $this->info($parsed['anchor']
            ? "Anchor: block {$parsed['anchor']['block']} / murabba {$parsed['anchor']['murabba']} / killa {$parsed['anchor']['killa']} @ {$parsed['anchor']['lat']}, {$parsed['anchor']['lon']}"
            : 'No anchor coordinate found — set placement in the map builder.');

        return self::SUCCESS;
    }

    /** Parse the xlsx into ['blocks' => [blockNo => [murabbaNo => [killas]]], 'anchor' => ?]. */
    private function parse(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return ['blocks' => [], 'anchor' => null];
        }

        $shared = [];
        if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $x = new SimpleXMLElement($ss);
            foreach ($x->si as $si) {
                $t = '';
                foreach ($si->xpath('.//*[local-name()="t"]') as $tt) {
                    $t .= (string) $tt;
                }
                $shared[] = $t;
            }
        }

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) {
            return ['blocks' => [], 'anchor' => null];
        }
        $xs = new SimpleXMLElement($sheet);

        $colIdx = function (string $ref): int {
            preg_match('/^([A-Z]+)/', $ref, $m);
            $c = $m[1] ?? 'A';
            $n = 0;
            for ($i = 0, $len = strlen($c); $i < $len; $i++) {
                $n = $n * 26 + (ord($c[$i]) - 64);
            }

            return $n - 1;
        };

        $blocks = [];
        $anchor = null;
        $curBlock = null;
        $curMur = null;
        foreach ($xs->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $i = $colIdx((string) $c['r']);
                $t = (string) $c['t'];
                $v = (string) $c->v;
                if ($t === 's') {
                    $v = $shared[(int) $v] ?? '';
                } elseif ($t === 'inlineStr') {
                    $v = (string) $c->is->t;
                }
                $cells[$i] = trim($v);
            }
            $a = $cells[0] ?? '';
            $b = $cells[1] ?? '';
            $lat = $cells[2] ?? '';
            $lon = $cells[3] ?? '';

            if ($a !== '' && str_contains($a, '/')) {
                [$bl, $mu] = explode('/', $a, 2);
                $curBlock = trim($bl);
                $curMur = (int) trim($mu);
                $blocks[$curBlock] ??= [];
                $blocks[$curBlock][$curMur] ??= [];
            }
            if ($b !== '' && $curBlock !== null) {
                $k = (int) $b;
                if (! in_array($k, $blocks[$curBlock][$curMur], true)) {
                    $blocks[$curBlock][$curMur][] = $k;
                }
                if ($anchor === null && ($lat !== '' || $lon !== '')) {
                    $anchor = ['block' => $curBlock, 'murabba' => $curMur, 'killa' => $k, 'lat' => (float) $lat, 'lon' => (float) $lon];
                }
            }
        }

        foreach ($blocks as &$murs) {
            ksort($murs, SORT_NUMERIC);
            foreach ($murs as &$ks) {
                sort($ks, SORT_NUMERIC);
            }
        }

        return ['blocks' => $blocks, 'anchor' => $anchor];
    }
}
