<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'is_headquarters',
        'active',
        'performed_by_user_id',
        'mercado_pago_access_token',
        'mercado_pago_user_id',
        'mercado_pago_connected_at',
    ];

    protected $casts = [
        'is_headquarters' => 'boolean',
        'active' => 'boolean',
        'mercado_pago_connected_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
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

    public function scopeHeadquarters($query)
    {
        return $query->where('is_headquarters', true);
    }
}
