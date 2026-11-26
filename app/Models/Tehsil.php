<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tehsil extends Model
{
    protected $fillable = ['district_id', 'name', 'name_ur', 'slug', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    protected static function boot()
    {
        parent::boot();
        static::saving(function ($m) {
            if (empty($m->slug) || $m->isDirty('name')) {
                $m->slug = Str::slug($m->name);
            }
        });
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function mouzas()
    {
        return $this->hasMany(Mouza::class);
    }
}
