<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class District extends Model
{
    protected $fillable = ['name', 'name_ur', 'slug', 'province', 'is_active', 'sort_order'];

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

    public function tehsils()
    {
        return $this->hasMany(Tehsil::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
