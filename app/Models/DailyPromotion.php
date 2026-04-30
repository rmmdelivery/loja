<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Filtra promoções válidas para o período atual com base no título:
     * - "Promoção do Dia"    → somente hoje
     * - "Promoção da Semana" → desta segunda-feira às 01:00 até hoje (se antes das 01:00, inclui semana anterior)
     * - "Promoção do Mês"   → do 1º dia do mês até hoje
     */
    public function scopeForCurrentPeriod(Builder $query): void
    {
        $now  = now();
        $today = $now->toDateString();

        // Início da semana vigente: segunda-feira às 01:00
        $weekBoundary = $now->copy()->startOfWeek(Carbon::MONDAY)->setTime(1, 0, 0);
        if ($now->lt($weekBoundary)) {
            $weekBoundary->subWeek();
        }
        $weekStart  = $weekBoundary->toDateString();
        $monthStart = $now->copy()->startOfMonth()->toDateString();

        $query->where(function (Builder $q) use ($today, $weekStart, $monthStart) {
            $q->where(function (Builder $q2) use ($today) {
                $q2->where('title', 'Promoção do Dia')
                    ->where('promotion_date', $today);
            })->orWhere(function (Builder $q2) use ($weekStart, $today) {
                $q2->where('title', 'Promoção da Semana')
                    ->whereBetween('promotion_date', [$weekStart, $today]);
            })->orWhere(function (Builder $q2) use ($monthStart, $today) {
                $q2->where('title', 'Promoção do Mês')
                    ->whereBetween('promotion_date', [$monthStart, $today]);
            });
        })->latest('promotion_date');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'daily_promotion_product')
            ->withPivot(['organization_id', 'unit_id']);
    }

    public function beverages(): BelongsToMany
    {
        return $this->belongsToMany(Beverage::class, 'daily_promotion_beverage')
            ->withPivot(['organization_id', 'unit_id']);
    }
}
