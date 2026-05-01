<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Unit extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'is_headquarters',
        'active',
        'deactivated_at',
        'slug_released_at',
        'performed_by_user_id',
        'mercado_pago_access_token',
        'mercado_pago_user_id',
        'mercado_pago_connected_at',
    ];

    protected $casts = [
        'is_headquarters' => 'boolean',
        'active' => 'boolean',
        'deactivated_at' => 'datetime',
        'slug_released_at' => 'datetime',
        'mercado_pago_connected_at' => 'datetime',
    ];

    protected $hidden = [
        'mercado_pago_access_token',
        'mercado_pago_user_id',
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeBySlug(Builder $query, string $slug): Builder
    {
        return $query->where('slug', $slug);
    }

    public function scopeHeadquarters(Builder $query): Builder
    {
        return $query->where('is_headquarters', true);
    }

    protected function mercadoPagoAccessToken(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $this->decryptSensitiveValue($value),
            set: fn($value) => filled($value) ? Crypt::encryptString((string) $value) : null,
        );
    }

    private function decryptSensitiveValue(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $value);
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}
