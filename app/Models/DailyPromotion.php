<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DailyPromotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'unit_id',
        'promotion_date',
        'title',
        'description',
        'combo_price',
        'combo_compare_price',
        'active',
    ];

    protected $casts = [
        'promotion_date' => 'date',
        'combo_price' => 'decimal:2',
        'combo_compare_price' => 'decimal:2',
        'active' => 'boolean',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'daily_promotion_product')
            ->withPivot(['organization_id', 'unit_id'])
            ->wherePivot('organization_id', $this->organization_id)
            ->wherePivot('unit_id', $this->unit_id);
    }

    public function beverages(): BelongsToMany
    {
        return $this->belongsToMany(Beverage::class, 'daily_promotion_beverage')
            ->withPivot(['organization_id', 'unit_id'])
            ->wherePivot('organization_id', $this->organization_id)
            ->wherePivot('unit_id', $this->unit_id);
    }
}
