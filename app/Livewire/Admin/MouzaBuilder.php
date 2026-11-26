<?php

namespace App\Livewire\Admin;

use App\Models\Mouza;
use App\Models\MouzaBlock;
use App\Support\Tools\MouzaExcelImporter;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admin Map Builder: position each block of a mouza on the satellite image
 * (anchor + bearing + killa size), then publish. Also imports a mouza from an
 * Excel sheet and deletes a mouza's data. All map interaction is client-side;
 * these methods persist placements and settings.
 */
class MouzaBuilder extends Component
{
    use WithFileUploads;

    public ?int $mouzaId = null;

    // Excel import form
    public $excelFile;

    public string $impDistrict = '';

    public string $impTehsil = '';

    public string $impMouza = '';

    // Control point form
    public string $cpBlock = '';

    public string $cpMurabba = '';

    public string $cpKilla = '';

    public string $cpLat = '';

    public string $cpLon = '';

    public function mount(): void
    {
        $this->mouzaId = (int) request('mouza') ?: Mouza::query()->orderBy('id')->value('id');
    }

    protected function mouza(): ?Mouza
    {
        return $this->mouzaId ? Mouza::find($this->mouzaId) : null;
    }

    protected function mouzaOrFail(): Mouza
    {
        return Mouza::findOrFail($this->mouzaId);
    }

    public function saveBlock($blockNo, $lat, $lon, $bearing, $killaM, $murabba, $killa): void
    {
        $block = $this->mouzaOrFail()->blocks()->where('block_no', (string) $blockNo)->firstOrFail();
        $block->update([
            'anchor_lat' => round((float) $lat, 7),
            'anchor_lon' => round((float) $lon, 7),
            'anchor_murabba' => (int) $murabba,
            'anchor_killa' => (int) $killa,
            'bearing' => round((float) $bearing, 3),
            'killa_m' => round((float) $killaM, 3),
            'placed' => true,
        ]);
        $this->dispatch('builder-saved', message: "Block {$blockNo} saved.");
    }

    /** Persist many block placements at once (used by Auto-arrange). */
    public function saveArranged($blocks): void
    {
        $mouza = $this->mouzaOrFail();
        foreach ((array) $blocks as $b) {
            $mouza->blocks()->where('block_no', (string) $b['block_no'])->update([
                'anchor_lat' => round((float) $b['lat'], 7),
                'anchor_lon' => round((float) $b['lon'], 7),
                'anchor_murabba' => (int) $b['murabba'],
                'anchor_killa' => (int) $b['killa'],
                'bearing' => round((float) $b['bearing'], 3),
                'killa_m' => round((float) $b['killaM'], 3),
                'placed' => true,
            ]);
        }
        $this->dispatch('builder-saved', message: count((array) $blocks) . ' blocks saved.');
    }

    public function clearBlock($blockNo): void
    {
        $this->mouzaOrFail()->blocks()->where('block_no', (string) $blockNo)->update([
            'placed' => false, 'anchor_lat' => null, 'anchor_lon' => null,
            'anchor_murabba' => null, 'anchor_killa' => null,
        ]);
        $this->dispatch('builder-saved', message: "Block {$blockNo} placement cleared.");
    }

    public function saveMouzaSettings($bearing, $killaM, $centerLat, $centerLon, $zoom): void
    {
        $this->mouzaOrFail()->update([
            'bearing' => round((float) $bearing, 3),
            'killa_m' => round((float) $killaM, 3),
            'center_lat' => $centerLat !== null ? round((float) $centerLat, 7) : null,
            'center_lon' => $centerLon !== null ? round((float) $centerLon, 7) : null,
            'zoom' => (int) $zoom,
        ]);
        $this->dispatch('builder-saved', message: 'Mouza settings saved.');
    }

    public function togglePublish(): void
    {
        $m = $this->mouzaOrFail();
        $m->status = $m->status === 'published' ? 'draft' : 'published';
        $m->save();
        $this->dispatch('builder-saved', message: 'Status: ' . $m->status);
    }

    /** Upload an Excel → new mouza, imported and auto-arranged from its anchor coordinate. */
    public function importExcel()
    {
        $this->validate([
            'excelFile' => 'required|file|mimes:xlsx,xls|max:10240',
            'impDistrict' => 'required|string|max:120',
            'impTehsil' => 'required|string|max:120',
            'impMouza' => 'required|string|max:120',
        ]);

        $parsed = MouzaExcelImporter::parse($this->excelFile->getRealPath());
        if (empty($parsed['blocks'])) {
            $this->addError('excelFile', 'Excel mein koi block/killa data nahi mila (columns: block/murabba, killa, lat, lon).');

            return null;
        }

        $mouza = MouzaExcelImporter::import(
            $parsed, $this->impDistrict, $this->impTehsil, $this->impMouza, 'Punjab', auth()->id()
        );

        session()->flash('builderFlash', "Imported \"{$mouza->name}\" — " . $mouza->blocks()->count() . ' blocks, ' . $mouza->murabbas()->count() . ' murabbas.');

        return $this->redirectRoute('admin.mouza-builder', ['mouza' => $mouza->id], navigate: false);
    }

    /** Delete the current mouza and all its map data (blocks, murabbas, access). */
    public function deleteMouzaData()
    {
        $mouza = $this->mouza();
        if ($mouza) {
            $mouza->delete(); // cascades to blocks/murabbas/mouza_user
        }
        $next = Mouza::query()->orderBy('id')->value('id');

        return $this->redirectRoute('admin.mouza-builder', $next ? ['mouza' => $next] : [], navigate: false);
    }

    /** Add a ground control point (a known killa with its real GPS coordinate). */
    public function addControlPoint(): void
    {
        $mouza = $this->mouza();
        if (! $mouza) {
            return;
        }
        $this->validate([
            'cpBlock' => 'required|string|max:20',
            'cpMurabba' => 'required|integer|min:1|max:16',
            'cpKilla' => 'required|integer|min:1|max:25',
            'cpLat' => 'required|numeric|between:-90,90',
            'cpLon' => 'required|numeric|between:-180,180',
        ]);
        $mouza->controlPoints()->create([
            'block_no' => trim($this->cpBlock),
            'murabba_no' => (int) $this->cpMurabba,
            'killa_no' => (int) $this->cpKilla,
            'lat' => round((float) $this->cpLat, 7),
            'lon' => round((float) $this->cpLon, 7),
        ]);
        $this->reset(['cpMurabba', 'cpKilla', 'cpLat', 'cpLon']);
        $this->dispatch('builder-saved', message: 'Control point added.');
    }

    public function removeControlPoint($id): void
    {
        $mouza = $this->mouza();
        if ($mouza) {
            $mouza->controlPoints()->whereKey($id)->delete();
        }
        $this->dispatch('builder-saved', message: 'Control point removed.');
    }

    public function render()
    {
        $mouza = $this->mouza();

        $blocks = collect();
        $murabbas = [];
        $shajraUrl = null;
        $controlPoints = collect();

        if ($mouza) {
            $controlPoints = $mouza->controlPoints()->orderBy('id')->get();
            $blocks = $mouza->blocks()->get()->map(fn (MouzaBlock $b) => [
                'block_no' => $b->block_no,
                'placed' => (bool) $b->placed,
                'anchor_lat' => $b->anchor_lat,
                'anchor_lon' => $b->anchor_lon,
                'anchor_murabba' => $b->anchor_murabba,
                'anchor_killa' => $b->anchor_killa,
                'bearing' => $b->bearing,
                'killa_m' => $b->killa_m,
            ])->values();

            foreach ($mouza->murabbas()->get() as $mm) {
                $murabbas[$mm->block_no][$mm->murabba_no] = $mm->killas ?? [];
            }

            foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
                if (is_file(base_path("mouza/{$mouza->slug}-shajra.{$ext}"))) {
                    $shajraUrl = asset("mouza/{$mouza->slug}-shajra.{$ext}");
                    break;
                }
            }
        }

        return view('livewire.admin.mouza-builder', [
            'mouza' => $mouza,
            'allMouzas' => Mouza::with('tehsil.district')->orderBy('name')->get(),
            'blocks' => $blocks,
            'murabbas' => $murabbas,
            'shajraUrl' => $shajraUrl,
            'controlPoints' => $controlPoints,
        ])->layout('layouts.admin-app', ['title' => 'Mouza Map Builder']);
    }
}
