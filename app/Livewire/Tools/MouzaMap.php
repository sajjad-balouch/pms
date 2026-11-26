<?php

namespace App\Livewire\Tools;

use App\Support\Tools\MianwaliMouza;
use App\Support\Tools\MouzaDemo;
use App\Support\Tools\ToolCatalog;
use Livewire\Component;

/**
 * Naqsha: full-screen mouza map. Pick a mouza and murabba, see the killa grid
 * on satellite imagery, and measure plots in kanal/marla. All interaction is
 * client-side (Leaflet); nothing is saved on the server in this demo.
 */
class MouzaMap extends Component
{
    public function render()
    {
        return view('livewire.tools.mouza-map', [
            'mouza' => MouzaDemo::data(),
            'mianwali' => MianwaliMouza::data(),
        ])->layout('layouts.front-app', ToolCatalog::meta('mouza'));
    }
}
