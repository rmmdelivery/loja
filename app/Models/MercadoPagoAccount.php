<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class MercadoPagoAccount extends Model
{
    public const MODE_ORGANIZATION = 'organization_retains';

    public const MODE_UNIT = 'unit_own_account';

    protected $fillable = [
        'organization_id',
        'unit_id',
        'access_token',
        'mp_user_id',
        'receiving_mode',
        'connected_at',
    ];

    protected $casts = [
        'connected_at' => 'datetime',
    ];

    protected $hidden = [
        'access_token',
    ];

    protected $attributes = [
        'receiving_mode' => self::MODE_ORGANIZATION,
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function isConnected(): bool
    {
        return filled($this->access_token) && filled($this->mp_user_id);
    }

    public function usesOrgMode(): bool
    {
        return $this->receiving_mode === self::MODE_ORGANIZATION;
    }

    public function usesUnitMode(): bool
    {
        return $this->receiving_mode === self::MODE_UNIT;
    }

    public function getReceivingModeLabelAttribute(): string
    {
        return match ($this->receiving_mode) {
            self::MODE_UNIT => 'Cada filial com sua própria conta',
            default => 'Reter faturamento na organização',
        };
    }

    protected function accessToken(): Attribute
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
        } catch (\Exception) {
            return null;
        }
    }
}
