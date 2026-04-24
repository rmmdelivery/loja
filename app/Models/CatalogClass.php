<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogClass extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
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

    public function subclasses(): HasMany
    {
        return $this->hasMany(CatalogSubclass::class);
    }

    public function additionals(): HasMany
    {
        return $this->hasMany(ProductAdditional::class, 'catalog_class_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }
}
