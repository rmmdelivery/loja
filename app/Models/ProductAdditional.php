<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAdditional extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
        'catalog_class_id',
        'name',
        'price',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sort_order' => 'integer',
        'active' => 'boolean',
    ];

    public function catalogClass(): BelongsTo
    {
        return $this->belongsTo(CatalogClass::class, 'catalog_class_id');
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where('organization_id', $organizationId)
            ->where('unit_id', $unitId);
    }
}