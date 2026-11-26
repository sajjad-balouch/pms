<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MouzaBlock extends Model
{
    protected $fillable = [
        'mouza_id', 'block_no', 'anchor_lat', 'anchor_lon',
        'anchor_murabba', 'anchor_killa', 'bearing', 'killa_m', 'placed', 'sort_order',
    ];

    protected $casts = [
        'anchor_lat' => 'float', 'anchor_lon' => 'float',
        'anchor_murabba' => 'integer', 'anchor_killa' => 'integer',
        'bearing' => 'float', 'killa_m' => 'float',
        'placed' => 'boolean', 'sort_order' => 'integer',
    ];

    public function mouza()
    {
        return $this->belongsTo(Mouza::class);
    }

    public function murabbas()
    {
        return $this->hasMany(MouzaMurabba::class, 'block_no', 'block_no')
            ->where('mouza_id', $this->mouza_id);
    }
}
