<?php

namespace App\Services;

use App\Domain\Dashboard\DashboardDomain;
use App\Models\Dashboard\DashboardData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardMetricsService
{
    public function __construct(private readonly DashboardDomain $dashboardDomain) {}

    public function compute(int $organizationId, int $unitId): DashboardData
    {
        $cacheKey = "dashboard:metrics:org:{$organizationId}:unit:{$unitId}:" . now()->format('YmdHi');

        return Cache::remember($cacheKey, now()->addSeconds(60), function () use ($organizationId, $unitId): DashboardData {
            $now = Carbon::now();
            $today = $now->copy()->startOfDay();
            $monthStart = $now->copy()->startOfMonth();
            $monthEnd = $now->copy()->endOfMonth();

            $pedidosSeparacao = DB::table('orders')
                ->select([
                    'orders.id',
                    'orders.total',
                    'orders.created_at',
                    'orders.customer_name',
                    'orders.customer_email',
                    'orders.fulfillment_status',
                ])
                ->where('orders.organization_id', $organizationId)
                ->where('orders.unit_id', $unitId)
                ->where('orders.fulfillment_status', 'separacao')
                ->orderByDesc('orders.created_at')
                ->get()
                ->map(fn($row) => $this->dashboardDomain->mapPedidoSeparacaoRow($row))
                ->all();

            $qtdPedidosSeparacao = count($pedidosSeparacao);

            $receitaDia = (float) DB::table('orders')
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->where('status', 'paid')
                ->whereBetween('created_at', [$today, $today->copy()->endOfDay()])
                ->sum('total');

            $receitaMes = (float) DB::table('orders')
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->where('status', 'paid')
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('total');

            $beveragesHasStock = Schema::hasColumn('beverages', 'stock');

            $qtdBebidasAtivas = (int) DB::table('beverages')
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->where('active', 1)
                ->count();

            $qtdBebidasEmAlerta = (int) DB::table('beverages')
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->where(function ($query) use ($beveragesHasStock): void {
                    $query->where('active', 0);

                    if ($beveragesHasStock) {
                        $query->orWhere('stock', '<=', 10);
                    }
                })
                ->count();

            $beverageColumns = ['id', 'sku', 'name', 'price', 'active'];

            if ($beveragesHasStock) {
                $beverageColumns[] = 'stock';
            } else {
                $beverageColumns[] = DB::raw('NULL as stock');
            }

            $bebidasEmAlerta = DB::table('beverages')
                ->select($beverageColumns)
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->where(function ($query) use ($beveragesHasStock): void {
                    $query->where('active', 0);

                    if ($beveragesHasStock) {
                        $query->orWhere('stock', '<=', 10);
                    }
                })
                ->orderBy('name')
                ->get()
                ->map(fn($row) => $this->dashboardDomain->mapBebidaEmAlertaRow($row))
                ->all();

            $totalSacAberto = Schema::hasTable('support_tickets')
                ? (int) DB::table('support_tickets')
                    ->where('organization_id', $organizationId)
                    ->where('unit_id', $unitId)
                    ->whereIn('status', ['open', 'aberto'])
                    ->count()
                : 0;

            return new DashboardData(
                receitaDia: $receitaDia,
                receitaMes: $receitaMes,
                qtdBebidasAtivas: $qtdBebidasAtivas,
                qtdBebidasEmAlerta: $qtdBebidasEmAlerta,
                totalSacAberto: $totalSacAberto,
                qtdPedidosSeparacao: $qtdPedidosSeparacao,
                pedidosSeparacao: $pedidosSeparacao,
                bebidasEmAlerta: $bebidasEmAlerta
            );
        });
    }
}
