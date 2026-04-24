<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Beverage extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'unit_id',
        'global_beverage_id',
        'sku',
        'brand',
        'name',
        'volume_ml',
        'package_type',
        'description',
        'price',
        'cost_price',
        'image_url',
        'image_path',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'volume_ml' => 'integer',
    ];

    protected $appends = ['cover_url'];

    public function globalBeverage(): BelongsTo
    {
        return $this->belongsTo(GlobalBeverage::class, 'global_beverage_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function getCoverUrlAttribute(): string
    {
        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            return route('bebida.image', ['beverage' => $this->getKey()], false);
        }

        if ($this->image_url) {
            return $this->image_url;
        }

        return asset('images/bebidas.png');
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }
}
