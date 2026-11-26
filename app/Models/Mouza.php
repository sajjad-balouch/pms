<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Mouza extends Model
{
    protected $fillable = [
        'tehsil_id', 'name', 'name_ur', 'slug', 'bearing', 'killa_m',
        'center_lat', 'center_lon', 'zoom', 'status', 'is_active', 'notes', 'created_by',
    ];

    protected $casts = [
        'bearing' => 'float', 'killa_m' => 'float',
        'center_lat' => 'float', 'center_lon' => 'float',
        'zoom' => 'integer', 'is_active' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        static::saving(function ($m) {
            if (empty($m->slug) || $m->isDirty('name')) {
                $m->slug = Str::slug($m->name);
            }
        });
    }

    public function tehsil()
    {
        return $this->belongsTo(Tehsil::class);
    }

    public function blocks()
    {
        return $this->hasMany(MouzaBlock::class)->orderBy('sort_order')->orderBy('block_no');
    }

    public function murabbas()
    {
        return $this->hasMany(MouzaMurabba::class);
    }

    public function controlPoints()
    {
        return $this->hasMany(MouzaControlPoint::class);
    }

    /** Users granted paid access to this mouza. */
    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('granted_by', 'expires_at')->withTimestamps();
    }

    public function scopePublished($q)
    {
        return $q->where('status', 'published')->where('is_active', true);
    }

    /** Does the given user currently have access (admin always; else a non-expired grant)? */
    public function accessibleBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }

        return $this->users()
            ->where('users.id', $user->id)
            ->where(function ($q) {
                $q->whereNull('mouza_user.expires_at')->orWhere('mouza_user.expires_at', '>', now());
            })->exists();
    }
}
