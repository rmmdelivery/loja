<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveCoverImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Beverage extends Model
{
    use HasFactory;
    use HasResponsiveCoverImage;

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

    protected $appends = ['cover_url', 'cover_srcset'];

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

    public function getVolumeLabelAttribute(): string
    {
        if (!$this->volume_ml) {
            return '';
        }
        if ($this->volume_ml >= 1000) {
            $liters = $this->volume_ml / 1000;
            $formatted = rtrim(rtrim(number_format($liters, 3, ',', ''), '0'), ',');
            return $formatted . ' L';
        }
        return $this->volume_ml . ' ml';
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->resolveResponsiveCoverData(
            $this->image_path,
            $this->image_url,
            asset('images/bebidas.png'),
            fn(): string => route('bebida.image', ['beverage' => $this->getKey()], false)
        )['src'];
    }

    public function getCoverSrcsetAttribute(): string
    {
        return $this->resolveResponsiveCoverData(
            $this->image_path,
            $this->image_url,
            asset('images/bebidas.png'),
            fn(): string => route('bebida.image', ['beverage' => $this->getKey()], false)
        )['srcset'];
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }
}
