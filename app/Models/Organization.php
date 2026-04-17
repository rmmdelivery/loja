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
        'mercado_pago_access_token',
        'mercado_pago_user_id',
        'mercado_pago_connected_at',
        'saas_commission_percentage',
    ];

    protected $casts = [
        'active' => 'boolean',
        'mercado_pago_connected_at' => 'datetime',
        'saas_commission_percentage' => 'float',
    ];

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function headquarters(): Unit
    {
        return $this->units()->where('is_headquarters', true)->firstOrFail();
    }

    public function isMercadoPagoConnected(): bool
    {
        return filled($this->mercado_pago_access_token) && filled($this->mercado_pago_user_id);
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
