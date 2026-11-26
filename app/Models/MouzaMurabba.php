<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MouzaMurabba extends Model
{
    protected $fillable = ['mouza_id', 'block_no', 'murabba_no', 'killas'];

    protected $casts = ['murabba_no' => 'integer', 'killas' => 'array'];

    public function mouza()
    {
        return $this->belongsTo(Mouza::class);
    }
}
