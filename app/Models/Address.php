<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id',
        'organization_id',
        'unit_id',
        'full_name',
        'phone',
        'phone_digits',
        'is_preferred',
        'is_alternative',
        'logradouro',
        'numero',
        'complemento',
        'bairro',
        'cidade',
        'estado',
        'cep',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'is_preferred' => 'boolean',
        'is_alternative' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }

    public function scopePreferredByPhone(Builder $query, int $organizationId, int $unitId, string $phoneDigits): Builder
    {
        return $query
            ->tenant($organizationId, $unitId)
            ->where('phone_digits', $phoneDigits)
            ->where('is_preferred', true);
    }

    public function scopePreferredByCustomer(Builder $query, int $organizationId, int $unitId, string $phoneDigits): Builder
    {
        return $query->preferredByPhone($organizationId, $unitId, $phoneDigits);
    }
}
