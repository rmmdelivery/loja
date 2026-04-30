<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionComboItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'promotion_combo_id',
        'organization_id',
        'unit_id',
        'item_type',
        'product_id',
        'beverage_id',
        'product_price_slug',
        'quantity',
        'sort_order',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'sort_order' => 'integer',
    ];

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        if ($organizationId <= 0 || $unitId <= 0) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }

    public function combo(): BelongsTo
    {
        return $this->belongsTo(PromotionCombo::class, 'promotion_combo_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function beverage(): BelongsTo
    {
        return $this->belongsTo(Beverage::class);
    }
}
