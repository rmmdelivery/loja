<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
        'raio_km',
        'valor',
        'ativo',
        'ordem',
    ];

    protected $casts = [
        'raio_km' => 'float',
        'valor' => 'decimal:2',
        'ativo' => 'boolean',
        'ordem' => 'integer',
    ];

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query
            ->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }
}
