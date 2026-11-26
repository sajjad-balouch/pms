<?php

namespace App\Support\Tools;

use App\Models\District;
use App\Models\Mouza;
use App\Models\MouzaBlock;
use App\Models\MouzaMurabba;
use App\Models\Tehsil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SimpleXMLElement;
use ZipArchive;

/**
 * Parse a killa-number Excel (.xlsx) and build a mouza from it.
 *
 * Columns: A = "block/murabba" (e.g. 232/16), B = killa number,
 * C = latitude, D = longitude (only on the one anchor killa row).
 *
 * After importing, autoArrange() positions every block on the map from that one
 * anchor coordinate using the murabbabandi grid rule (East = block +20, South = +1),
 * so the whole mouza is drawn automatically.
 */
class MouzaExcelImporter
{
    /** Parse the xlsx → ['blocks' => [blockNo => [murabbaNo => [killas]]], 'anchor' => ?]. */
    public static function parse(string $path): array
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

    /** Create district/tehsil/mouza + blocks + murabbas, set the anchor, and auto-arrange. */
    public static function import(array $parsed, string $districtName, string $tehsilName, string $mouzaName, string $province = 'Punjab', ?int $userId = null): Mouza
    {
        return DB::transaction(function () use ($parsed, $districtName, $tehsilName, $mouzaName, $province, $userId) {
            $district = District::firstOrCreate(
                ['slug' => Str::slug($districtName)],
                ['name' => $districtName, 'province' => $province]
            );
            $tehsil = Tehsil::firstOrCreate(
                ['district_id' => $district->id, 'slug' => Str::slug($tehsilName)],
                ['name' => $tehsilName]
            );
            // A fresh mouza each import; if the slug already exists under this tehsil, suffix it.
            $slug = Str::slug($mouzaName);
            $base = $slug;
            $n = 2;
            while (Mouza::where('tehsil_id', $tehsil->id)->where('slug', $slug)->exists()) {
                $slug = $base . '-' . $n++;
            }
            $mouza = Mouza::create([
                'tehsil_id' => $tehsil->id,
                'name' => $mouzaName,
                'slug' => $slug,
                'created_by' => $userId,
            ]);

            $anchor = $parsed['anchor'];
            if ($anchor) {
                $mouza->center_lat = $anchor['lat'];
                $mouza->center_lon = $anchor['lon'];
                $mouza->save();
            }

            $sort = 0;
            foreach ($parsed['blocks'] as $blockNo => $murabbas) {
                $isAnchorBlock = $anchor && (string) $anchor['block'] === (string) $blockNo;
                MouzaBlock::create([
                    'mouza_id' => $mouza->id,
                    'block_no' => (string) $blockNo,
                    'sort_order' => $sort++,
                    'anchor_lat' => $isAnchorBlock ? $anchor['lat'] : null,
                    'anchor_lon' => $isAnchorBlock ? $anchor['lon'] : null,
                    'anchor_murabba' => $isAnchorBlock ? $anchor['murabba'] : null,
                    'anchor_killa' => $isAnchorBlock ? $anchor['killa'] : null,
                    'placed' => $isAnchorBlock,
                ]);
                foreach ($murabbas as $murabbaNo => $killas) {
                    MouzaMurabba::create([
                        'mouza_id' => $mouza->id,
                        'block_no' => (string) $blockNo,
                        'murabba_no' => (int) $murabbaNo,
                        'killas' => array_values($killas),
                    ]);
                }
            }

            self::autoArrange($mouza->fresh('blocks'));

            return $mouza->fresh();
        });
    }

    /**
     * Position every block from the one anchor coordinate using the grid rule:
     * East = block +20, South = block +1 (so col = (no-min)/20, row = (no-min)%20).
     */
    public static function autoArrange(Mouza $mouza): void
    {
        $blocks = $mouza->blocks()->get();
        $anchor = $blocks->first(fn ($b) => $b->anchor_lat !== null);
        if (! $anchor) {
            return;
        }
        $minNo = $blocks->min(fn ($b) => (int) $b->block_no);
        $killaM = (float) ($anchor->killa_m ?: $mouza->killa_m ?: 63.616);
        $bearing = (float) ($anchor->bearing ?: 0);
        $blockDim = 20 * $killaM;
        $th = deg2rad($bearing);
        $cos = cos($th);
        $sin = sin($th);
        $latR = deg2rad((float) $anchor->anchor_lat);
        $colOf = fn ($no) => intdiv((int) $no - $minNo, 20);
        $rowOf = fn ($no) => ((int) $no - $minNo) % 20;
        $acol = $colOf($anchor->block_no);
        $arow = $rowOf($anchor->block_no);

        foreach ($blocks as $b) {
            if ($b->id === $anchor->id) {
                continue;
            }
            $dcol = $colOf($b->block_no) - $acol;
            $drow = $rowOf($b->block_no) - $arow;
            $east = $dcol * $blockDim;
            $north = -$drow * $blockDim;
            $eT = $east * $cos + $north * $sin;
            $nT = -$east * $sin + $north * $cos;
            $b->anchor_lat = round((float) $anchor->anchor_lat + $nT / 111320, 7);
            $b->anchor_lon = round((float) $anchor->anchor_lon + $eT / (111320 * cos($latR)), 7);
            $b->anchor_murabba = $anchor->anchor_murabba;
            $b->anchor_killa = $anchor->anchor_killa;
            $b->bearing = $bearing;
            $b->killa_m = $killaM;
            $b->placed = true;
            $b->save();
        }
    }
}
