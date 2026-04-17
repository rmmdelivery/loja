<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StoreAddress extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
        'cep',
        'logradouro',
        'numero',
        'bairro',
        'cidade',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId);
    }
}