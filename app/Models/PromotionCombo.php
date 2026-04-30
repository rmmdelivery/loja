<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionCombo extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'unit_id',
        'name',
        'description',
        'combo_price',
        'combo_compare_price',
        'sort_order',
        'active',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'combo_price' => 'decimal:2',
        'combo_compare_price' => 'decimal:2',
        'active' => 'boolean',
        'sort_order' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        if ($organizationId <= 0 || $unitId <= 0) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }

    public function scopeActiveWindow(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where($this->qualifyColumn('active'), true)
            ->where(function (Builder $windowQuery) use ($now): void {
                $windowQuery->whereNull($this->qualifyColumn('starts_at'))
                    ->orWhere($this->qualifyColumn('starts_at'), '<=', $now);
            })
            ->where(function (Builder $windowQuery) use ($now): void {
                $windowQuery->whereNull($this->qualifyColumn('ends_at'))
                    ->orWhere($this->qualifyColumn('ends_at'), '>=', $now);
            });
    }

    public function items(): HasMany
    {
        return $this->hasMany(PromotionComboItem::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
