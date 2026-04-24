<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSize extends Model
{
    protected $table = 'product_price';

    protected $fillable = [
        'organization_id',
        'unit_id',
        'product_id',
        'name',
        'type',
        'slug',
        'slice_count',
        'diameter_cm',
        'flavors_allowed',
        'price',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'organization_id' => 'integer',
        'unit_id' => 'integer',
        'slice_count' => 'integer',
        'diameter_cm' => 'decimal:2',
        'flavors_allowed' => 'integer',
        'price' => 'decimal:2',
        'sort_order' => 'integer',
        'active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $size): void {
            if ($size->organization_id !== null && $size->unit_id !== null) {
                return;
            }

            $product = $size->relationLoaded('product')
                ? $size->product
                : Product::query()->find($size->product_id);

            if ($product === null) {
                return;
            }

            $size->organization_id ??= $product->organization_id;
            $size->unit_id ??= $product->unit_id;
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        if ($organizationId <= 0 || $unitId <= 0) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }
}
