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

        $query = Order::query()
            ->tenant($organizationId, $unitId)
            ->with(['items.product.catalogClass', 'items.beverage'])
            ->oldest();

        if ($statusFilter === 'prepared') {
            $query
                ->where('status', 'paid')
                ->where('fulfillment_status', 'preparado');
        } else {
            $query->where('status', $statusFilter);
        }

        return $query
            ->get()
            ->map(function (Order $order): ?array {
                $items = $order->items
                    ->filter(fn($item): bool => ($item->item_type ?? ($item->beverage_id ? 'beverage' : 'product')) !== 'beverage')
                    ->map(function ($item): array {
                        $itemType = $item->item_type
                            ?? ($item->beverage_id ? 'beverage' : 'product');

                        $baseName = $item->item_name
                            ?: ($item->product?->name ?? "Item #{$item->id}");

                        $className = trim((string) ($item->product?->catalogClass?->name ?? ''));
                        $displayName = $className !== '' ? $className . ' - ' . $baseName : $baseName;

                        $sizeLabel = trim((string) ($item->size_label ?? ''));

                        return [
                            'qty'        => (int) $item->quantity,
                            'name'       => $displayName,
                            'type'       => $itemType,
                            'size_label' => $itemType === 'pizza_builder'
                                ? ($sizeLabel !== '' ? $sizeLabel : null)
                                : $this->normalizeKitchenSizeLabel($item->size_label),
                        ];
                    })
                    ->values()
                    ->all();

                if ($items === []) {
                    return null;
                }

                return [
                    'id'            => $order->id,
                    'customer_name' => $order->customer_name ?? $order->user?->name ?? 'Cliente',
                    'arrived_at'    => ($order->payment_confirmed_at ?? $order->updated_at)?->toIso8601String(),
                    'created_at'    => $order->created_at->toIso8601String(),
                    'fulfillment_status' => (string) $order->fulfillment_status,
                    'items'         => $items,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function resolveStatusFilter(Request $request): string
    {
        $status = strtolower((string) $request->query('status', 'paid'));

        return in_array($status, ['paid', 'pending', 'prepared'], true) ? $status : 'paid';
    }

    private function normalizeKitchenSizeLabel(?string $rawLabel): ?string
    {
        $label = trim((string) $rawLabel);
        if ($label === '') {
            return null;
        }

        $parts = array_values(array_filter(array_map('trim', explode('•', $label)), fn(string $part): bool => $part !== ''));

        $filtered = array_values(array_filter($parts, function (string $part): bool {
            $normalized = mb_strtolower($part);

            return ! preg_match('/\bfatias?\b|\bcm\b|\bsabores?\b/u', $normalized);
        }));

        if ($filtered === []) {
            return null;
        }

        return implode(' • ', $filtered);
    }
}
