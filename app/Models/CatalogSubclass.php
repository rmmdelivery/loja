<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogSubclass extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
        'catalog_class_id',
        'name',
        'slug',
        'sort_order',
        'is_system',
        'active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_system' => 'boolean',
        'active' => 'boolean',
    ];

    public function catalogClass(): BelongsTo
    {
        return $this->belongsTo(CatalogClass::class);
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }
}
