<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MouzaControlPoint extends Model
{
    protected $fillable = ['mouza_id', 'block_no', 'murabba_no', 'killa_no', 'lat', 'lon', 'note'];

    protected $casts = [
        'murabba_no' => 'integer',
        'killa_no' => 'integer',
        'lat' => 'float',
        'lon' => 'float',
    ];

    public function mouza()
    {
        return $this->belongsTo(Mouza::class);
    }
}
