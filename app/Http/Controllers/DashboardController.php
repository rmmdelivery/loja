<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        $statusFilter = $this->resolveStatusFilter($request);
        $kdsOrders = $this->loadKdsOrders(
            $tenantContext->organizationId(),
            $tenantContext->unitId(),
            $statusFilter
        );

        return view('dashboard', compact('kdsOrders', 'statusFilter'));
    }

    public function kds(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $statusFilter = $this->resolveStatusFilter($request);

        return response()->json(
            $this->loadKdsOrders(
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
                $statusFilter
            )
        );
    }

    private function loadKdsOrders(int $organizationId, int $unitId, string $statusFilter): array
    {
        if ($organizationId <= 0 || $unitId <= 0) {
            return [];
        }

        return Order::query()
            ->tenant($organizationId, $unitId)
            ->where('status', $statusFilter)
            ->with(['items.product'])
            ->oldest()
            ->get()
            ->map(fn(Order $order): array => [
                'id'            => $order->id,
                'customer_name' => $order->customer_name ?? $order->user?->name ?? 'Cliente',
                'arrived_at'    => ($order->payment_confirmed_at ?? $order->updated_at)?->toIso8601String(),
                'created_at'    => $order->created_at->toIso8601String(),
                'items'         => $order->items->map(fn($item): array => [
                    'qty'  => (int) $item->quantity,
                    'name' => $item->product?->name ?? "Produto #{$item->product_id}",
                ])->values()->all(),
            ])
            ->all();
    }

    private function resolveStatusFilter(Request $request): string
    {
        $status = strtolower((string) $request->query('status', 'paid'));

        return in_array($status, ['paid', 'pending'], true) ? $status : 'paid';
    }
}
