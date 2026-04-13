<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'active',
        'performed_by_user_id',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function headquarters(): Unit
    {
        return $this->units()->where('is_headquarters', true)->firstOrFail();
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeBySlug($query, string $slug)
    {
        return $query->where('slug', $slug);
    }
}
