<?php

namespace App\Support\Tools;

/**
 * Real mouza data (Mianwali) parsed from the owner's killa-number Excel.
 *
 * The Excel lists, per murabba ("block/murabba"), the killa numbers held, plus
 * one real coordinate for a single killa (the geo-anchor). Murabbabandi is a
 * regular grid — 5x5 killas per murabba, 4x4 murabbas per block — so from the
 * anchor coordinate, a bearing and the killa size the whole block is generated
 * on the map. The grid geometry itself is built client-side so bearing and size
 * can be calibrated live against the satellite image.
 */
class MianwaliMouza
{
    public static function data(): array
    {
        $file = resource_path('data/mianwali-mouza.json');
        $raw = is_file($file) ? json_decode((string) file_get_contents($file), true) : ['anchor' => null, 'blocks' => []];

        return [
            'id' => 'mianwali',
            'name' => 'Mianwali (real data)',
            'name_ur' => 'میانوالی — اصل ڈیٹا',
            'anchor' => $raw['anchor'] ?? null,
            'blocks' => $raw['blocks'] ?? [],
            // Calibration defaults — adjustable live in the UI.
            'config' => [
                'killaM' => 63.6158,   // side of a 1-acre killa, metres
                'bearing' => 0.0,      // grid rotation clockwise from true north
            ],
        ];
    }
}
