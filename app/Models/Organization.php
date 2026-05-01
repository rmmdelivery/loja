<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Organization extends Model
{
    public const MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION = 'organization_retains';

    public const MERCADO_PAGO_RECEIVING_MODE_UNIT = 'unit_own_account';

    protected $fillable = [
        'name',
        'slug',
        'active',
        'deactivated_at',
        'slug_released_at',
        'performed_by_user_id',
        'mercado_pago_receiving_mode',
        'mercado_pago_access_token',
        'mercado_pago_user_id',
        'mercado_pago_connected_at',
        'saas_commission_percentage',
    ];

    protected $casts = [
        'active' => 'boolean',
        'deactivated_at' => 'datetime',
        'slug_released_at' => 'datetime',
        'mercado_pago_connected_at' => 'datetime',
        'saas_commission_percentage' => 'float',
    ];

    protected $hidden = [
        'mercado_pago_access_token',
        'mercado_pago_user_id',
    ];

    protected $attributes = [
        'mercado_pago_receiving_mode' => self::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION,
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

    public function usesOrganizationMercadoPagoAccount(): bool
    {
        return $this->mercado_pago_receiving_mode === self::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION;
    }

    public function usesUnitMercadoPagoAccounts(): bool
    {
        return $this->mercado_pago_receiving_mode === self::MERCADO_PAGO_RECEIVING_MODE_UNIT;
    }

    public function hasRegisteredBranches(): bool
    {
        if ($this->relationLoaded('units')) {
            return $this->units->contains(fn(Unit $unit): bool => ! $unit->is_headquarters);
        }

        return $this->units()->where('is_headquarters', false)->exists();
    }

    public function canChangeMercadoPagoReceivingModeTo(string $mode): bool
    {
        if ($mode === $this->mercado_pago_receiving_mode) {
            return true;
        }

        if ($this->usesUnitMercadoPagoAccounts() && $this->hasRegisteredBranches()) {
            return false;
        }

        return in_array($mode, [
            self::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION,
            self::MERCADO_PAGO_RECEIVING_MODE_UNIT,
        ], true);
    }

    public function getMercadoPagoReceivingModeLabelAttribute(): string
    {
        return match ($this->mercado_pago_receiving_mode) {
            self::MERCADO_PAGO_RECEIVING_MODE_UNIT => 'Cada filial com sua propria conta',
            default => 'Reter faturamento na organizacao',
        };
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeBySlug(Builder $query, string $slug): Builder
    {
        return $query->where('slug', $slug);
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
