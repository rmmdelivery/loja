<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ManagerReportService
{
    /**
     * @return array<string, mixed>
     */
    public function buildReportData(int $year, bool $compare, int $organizationId, int $unitId): array
    {
        $cacheKey = "report:data:org:{$organizationId}:unit:{$unitId}:year:{$year}:compare:" . ($compare ? '1' : '0');

        return Cache::remember($cacheKey, now()->addSeconds(60), function () use ($year, $compare, $organizationId, $unitId): array {
        $prevYear = $year - 1;
        $monthLabels = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

        $columns = Cache::remember('report:order_items:columns', now()->addHours(6), function (): array {
            return DB::getSchemaBuilder()->getColumnListing('order_items');
        });
        $has = fn (string $column): bool => in_array($column, $columns, true);

        $priceCol = $has('price') ? 'price' : ($has('unit_price') ? 'unit_price' : null);
        $qtyCol = $has('quantity') ? 'quantity' : ($has('qty') ? 'qty' : null);
        $subtotalCol = $has('subtotal') ? 'subtotal' : ($has('line_total') ? 'line_total' : ($has('total') ? 'total' : null));

        if ($subtotalCol) {
            $revenuePerItem = "oi.{$subtotalCol}";
        } elseif ($priceCol && $qtyCol) {
            $revenuePerItem = "oi.{$priceCol} * oi.{$qtyCol}";
        } else {
            $revenuePerItem = '0';
        }

        $qtyExpr = $qtyCol ? "oi.{$qtyCol}" : '1';

        $salesRaw = DB::table('orders')
            ->selectRaw('YEAR(created_at) AS y, MONTH(created_at) AS m, COUNT(*) AS orders_count, SUM(total) AS revenue')
            ->when(!$compare, fn ($query) => $query->whereYear('created_at', $year))
            ->when($compare, fn ($query) => $query->whereIn(DB::raw('YEAR(created_at)'), [$year, $prevYear]))
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('status', 'paid')
            ->groupBy('y', 'm')
            ->get();

        $sales = [
            'current' => array_fill(1, 12, 0.0),
            'prev' => array_fill(1, 12, 0.0),
            'orders' => array_fill(1, 12, 0),
        ];

        foreach ($salesRaw as $row) {
            if ((int) $row->y === $year) {
                $sales['current'][(int) $row->m] = (float) $row->revenue;
                $sales['orders'][(int) $row->m] = (int) $row->orders_count;
                continue;
            }

            if ($compare && (int) $row->y === $prevYear) {
                $sales['prev'][(int) $row->m] = (float) $row->revenue;
            }
        }

        $marginRaw = DB::table('order_items AS oi')
            ->join('orders AS o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('products AS p', 'p.id', '=', 'oi.product_id')
            ->selectRaw("YEAR(o.created_at) AS y, MONTH(o.created_at) AS m, SUM($revenuePerItem) AS revenue, SUM(COALESCE(p.cost_price,0) * $qtyExpr) AS cost")
            ->when(!$compare, fn ($query) => $query->whereYear('o.created_at', $year))
            ->when($compare, fn ($query) => $query->whereIn(DB::raw('YEAR(o.created_at)'), [$year, $prevYear]))
            ->where('o.organization_id', $organizationId)
            ->where('o.unit_id', $unitId)
            ->where('o.status', 'paid')
            ->groupBy('y', 'm')
            ->get();

        $margin = [
            'profit_current' => array_fill(1, 12, 0.0),
            'profit_prev' => array_fill(1, 12, 0.0),
            'margin_pct' => array_fill(1, 12, 0.0),
        ];

        foreach ($marginRaw as $row) {
            $profit = (float) $row->revenue - (float) $row->cost;
            if ((int) $row->y === $year) {
                $margin['profit_current'][(int) $row->m] = $profit;
                $margin['margin_pct'][(int) $row->m] = ((float) $row->revenue > 0)
                    ? round(($profit / (float) $row->revenue) * 100, 2)
                    : 0.0;
                continue;
            }

            if ($compare && (int) $row->y === $prevYear) {
                $margin['profit_prev'][(int) $row->m] = $profit;
            }
        }

        $statusRaw = DB::table('orders')
            ->selectRaw('status, COUNT(*) AS c')
            ->whereYear('created_at', $year)
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->groupBy('status')
            ->pluck('c', 'status')
            ->all();

        $ordersByStatus = [
            'paid' => (int) ($statusRaw['paid'] ?? 0),
            'pending' => (int) ($statusRaw['pending'] ?? 0),
            'cancelled' => (int) ($statusRaw['cancelled'] ?? 0),
        ];

        $sacRaw = DB::table('support_tickets')
            ->selectRaw('MONTH(created_at) AS m, status, COUNT(*) AS c')
            ->whereYear('created_at', $year)
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->groupBy('m', 'status')
            ->get();

        $sac = [
            'open' => array_fill(1, 12, 0),
            'answered' => array_fill(1, 12, 0),
            'closed' => array_fill(1, 12, 0),
        ];

        foreach ($sacRaw as $row) {
            if (array_key_exists((string) $row->status, $sac)) {
                $sac[(string) $row->status][(int) $row->m] = (int) $row->c;
            }
        }

        $revenueSumExpr = "SUM($revenuePerItem)";
        $qtySumExpr = "SUM($qtyExpr)";

        $topProducts = DB::table('order_items AS oi')
            ->join('orders AS o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('products AS p', 'p.id', '=', 'oi.product_id')
            ->selectRaw("COALESCE(p.name, CONCAT('Produto #', oi.product_id)) AS label, $qtySumExpr AS qty, $revenueSumExpr AS revenue")
            ->where('o.organization_id', $organizationId)
            ->where('o.unit_id', $unitId)
            ->where('o.status', 'paid')
            ->whereYear('o.created_at', $year)
            ->groupBy('label')
            ->orderByDesc('qty')
            ->limit(10)
            ->get();

        $topCustomers = DB::table('orders AS o')
            ->leftJoin('users AS u', 'u.id', '=', 'o.user_id')
            ->selectRaw('COALESCE(u.name, CONCAT("Cliente #", o.user_id)) AS label, COUNT(*) AS orders_count, SUM(o.total) AS revenue')
            ->where('o.organization_id', $organizationId)
            ->where('o.unit_id', $unitId)
            ->where('o.status', 'paid')
            ->whereYear('o.created_at', $year)
            ->groupBy('label')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $registeredRaw = DB::table('users')
            ->selectRaw('MONTH(created_at) AS m, COUNT(*) AS c')
            ->whereYear('created_at', $year)
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('role', 'cliente')
            ->groupBy('m')
            ->pluck('c', 'm')
            ->all();

        $buyersRaw = DB::table('orders')
            ->selectRaw('MONTH(created_at) AS m, COUNT(DISTINCT user_id) AS c')
            ->whereYear('created_at', $year)
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('status', 'paid')
            ->groupBy('m')
            ->pluck('c', 'm')
            ->all();

        $abandoned = array_fill(1, 12, 0);
        $abandonedRaw = DB::table('users AS u')
            ->leftJoin('orders AS o', function ($join): void {
                $join->on('o.user_id', '=', 'u.id')->where('o.status', 'paid');
            })
            ->where('u.organization_id', $organizationId)
            ->where('u.unit_id', $unitId)
            ->where('u.role', 'cliente')
            ->whereYear('u.created_at', $year)
            ->selectRaw('MONTH(u.created_at) AS m, SUM(CASE WHEN o.id IS NULL THEN 1 ELSE 0 END) AS c')
            ->groupBy('m')
            ->get();

        foreach ($abandonedRaw as $row) {
            $abandoned[(int) $row->m] = (int) $row->c;
        }

        $registered = array_fill(1, 12, 0);
        $buyers = array_fill(1, 12, 0);
        foreach ($registeredRaw as $month => $count) {
            $registered[(int) $month] = (int) $count;
        }
        foreach ($buyersRaw as $month => $count) {
            $buyers[(int) $month] = (int) $count;
        }

        return [
            'year' => $year,
            'prevYear' => $prevYear,
            'compare' => $compare,
            'monthLabels' => $monthLabels,
            'sales' => [
                'revenue_current' => array_values($sales['current']),
                'revenue_prev' => array_values($sales['prev']),
                'orders_count' => array_values($sales['orders']),
            ],
            'margin' => [
                'profit_current' => array_values($margin['profit_current']),
                'profit_prev' => array_values($margin['profit_prev']),
                'margin_pct' => array_values($margin['margin_pct']),
            ],
            'ordersByStatus' => $ordersByStatus,
            'sac' => [
                'open' => array_values($sac['open']),
                'answered' => array_values($sac['answered']),
                'closed' => array_values($sac['closed']),
            ],
            'topProducts' => [
                'labels' => $topProducts->pluck('label')->toArray(),
                'qty' => $topProducts->pluck('qty')->map(fn ($value) => (int) $value)->toArray(),
                'revenue' => $topProducts->pluck('revenue')->map(fn ($value) => (float) $value)->toArray(),
            ],
            'topCustomers' => [
                'labels' => $topCustomers->pluck('label')->toArray(),
                'orders_count' => $topCustomers->pluck('orders_count')->map(fn ($value) => (int) $value)->toArray(),
                'revenue' => $topCustomers->pluck('revenue')->map(fn ($value) => (float) $value)->toArray(),
            ],
            'customers' => [
                'registered' => array_values($registered),
                'buyers' => array_values($buyers),
                'abandoned' => array_values($abandoned),
            ],
        ];
        });
    }
}
