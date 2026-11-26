<?php

namespace App\Support\Tools;

/**
 * Demo mouza generator for the Naqsha map.
 *
 * Builds a sample "Chak Demo" mouza on real satellite coordinates in Punjab:
 * a block of murabbas, each a 5x5 grid of one-acre killas, numbered in the
 * standard boustrophedon (snake) murabba pattern. This is placeholder geometry
 * so the map tools work end to end; real mouza/murabba/killa boundaries come
 * from the revenue record and are loaded separately.
 */
class MouzaDemo
{
    /** Side of a one-acre (killa) square, in metres. sqrt(43560 sq ft) = 208.71 ft. */
    private const KILLA_M = 63.6158;

    /** Killas per side of a murabba (5x5 = 25 killas = 1 murabba). */
    private const GRID = 5;

    /** Murabba block laid out as columns x rows. */
    private const COLS = 3;

    private const ROWS = 2;

    /** SW corner of the demo mouza (Punjab farmland, near Lodhran/Multan). */
    private const ORIGIN_LAT = 29.60000;

    private const ORIGIN_LON = 71.63000;

    public static function data(): array
    {
        $mPerDegLat = 111320.0;
        $mPerDegLon = 111320.0 * cos(deg2rad(self::ORIGIN_LAT));

        $kLat = self::KILLA_M / $mPerDegLat;   // killa height in degrees
        $kLon = self::KILLA_M / $mPerDegLon;   // killa width in degrees
        $murLat = self::GRID * $kLat;
        $murLon = self::GRID * $kLon;

        $killaFeatures = [];
        $murabbaFeatures = [];
        $murabbaList = [];

        $no = 0;
        for ($mr = 0; $mr < self::ROWS; $mr++) {        // murabba row, 0 = south
            for ($mc = 0; $mc < self::COLS; $mc++) {    // murabba col, 0 = west
                $no++;
                $mLon0 = self::ORIGIN_LON + $mc * $murLon;
                $mLat0 = self::ORIGIN_LAT + $mr * $murLat;

                $murabbaFeatures[] = self::poly($mLon0, $mLat0, $murLon, $murLat, [
                    'mouza_id' => 'chak-demo',
                    'murabba' => $no,
                ]);
                $murabbaList[] = [
                    'no' => $no,
                    'center' => [$mLon0 + $murLon / 2, $mLat0 + $murLat / 2],
                ];

                for ($r = 0; $r < self::GRID; $r++) {       // killa row inside murabba
                    for ($c = 0; $c < self::GRID; $c++) {   // killa col inside murabba
                        // Snake numbering starting TOP-LEFT, going down: top row 1-5 L->R, next R->L, etc.
                        // $r is row-from-bottom (north grows with $r), so convert to row-from-top.
                        $rowFromTop = (self::GRID - 1) - $r;
                        $killaNo = $rowFromTop * self::GRID + ($rowFromTop % 2 === 0 ? $c + 1 : self::GRID - $c);
                        $kLon0 = $mLon0 + $c * $kLon;
                        $kLat0 = $mLat0 + $r * $kLat;
                        $killaFeatures[] = self::poly($kLon0, $kLat0, $kLon, $kLat, [
                            'mouza_id' => 'chak-demo',
                            'murabba' => $no,
                            'killa' => $killaNo,
                        ]);
                    }
                }
            }
        }

        $centerLon = self::ORIGIN_LON + (self::COLS * $murLon) / 2;
        $centerLat = self::ORIGIN_LAT + (self::ROWS * $murLat) / 2;

        return [
            'mouzas' => [[
                'id' => 'chak-demo',
                'name' => 'Chak Demo',
                'name_ur' => 'چک ڈیمو (نمونہ)',
                'center' => [$centerLon, $centerLat],
                'zoom' => 16,
                'murabbas' => $murabbaList,
            ]],
            'killas' => ['type' => 'FeatureCollection', 'features' => $killaFeatures],
            'murabbaOutlines' => ['type' => 'FeatureCollection', 'features' => $murabbaFeatures],
        ];
    }

    /** A rectangular GeoJSON polygon from a SW corner plus width/height in degrees. */
    private static function poly(float $lon, float $lat, float $w, float $h, array $props): array
    {
        $ring = [
            [$lon, $lat],
            [$lon + $w, $lat],
            [$lon + $w, $lat + $h],
            [$lon, $lat + $h],
            [$lon, $lat],
        ];

        return [
            'type' => 'Feature',
            'properties' => $props,
            'geometry' => ['type' => 'Polygon', 'coordinates' => [$ring]],
        ];
    }
}
