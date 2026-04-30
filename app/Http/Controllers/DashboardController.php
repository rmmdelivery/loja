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
            ->with(['items.product.catalogClass', 'items.beverage', 'payment'])
            ->oldest();

        if ($statusFilter === 'prepared') {
            // Preparado no dashboard representa produção concluída.
            $query->where('producao', 'preparado');
        } else {
            // Pago/Aguardando no dashboard sempre consideram produção ainda aguardando.
            $query->where(function ($productionQuery): void {
                $productionQuery->where('producao', 'aguardando')
                    ->orWhereNull('producao');
            });

            $normalizedStatus = Order::normalizePaymentStatus($statusFilter);

            $query->where(function ($paymentQuery) use ($normalizedStatus): void {
                $paymentQuery->where('payment_status', $normalizedStatus)
                    ->orWhereHas('payment', fn($builder) => $builder->where('status', $normalizedStatus));

                if ($normalizedStatus === 'approved') {
                    $paymentQuery->orWhere('status', 'paid');
                }

                if ($normalizedStatus === 'pending') {
                    $paymentQuery->orWhere('status', 'pending');
                }
            });
        }

        return $query
            ->get()
            ->map(function (Order $order): array {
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
                    $items = [[
                        'qty' => 1,
                        'name' => 'Pedido sem itens visiveis',
                        'type' => 'system',
                        'size_label' => null,
                    ]];
                }

                $producao = (string) ($order->producao ?? 'aguardando');

                // Ao voltar para "aguardando" pelo dashboard, usa updated_at como nova
                // referência de tempo para reiniciar a urgência do card.
                $arrivedAt = $producao === 'preparado'
                    ? ($order->payment_confirmed_at ?? $order->created_at)
                    : ($order->updated_at ?? $order->payment_confirmed_at ?? $order->created_at);

                return [
                    'id'            => $order->id,
                    'customer_name' => $order->customer_name ?? $order->user?->name ?? 'Cliente',
                    'arrived_at'    => $arrivedAt?->toIso8601String(),
                    'created_at'    => $order->created_at->toIso8601String(),
                    'fulfillment_status' => (string) $order->fulfillment_status,
                    'producao' => $producao,
                    'producao_preparado_at' => $order->producao_preparado_at?->toIso8601String(),
                    'is_recovered' => $producao === 'aguardando' && $order->producao_preparado_at !== null,
                    'items'         => $items,
                ];
            })
            ->values()
            ->all();
    }

    private function resolveStatusFilter(Request $request): string
    {
        $status = Order::normalizePaymentStatus((string) $request->query('status', 'approved'));

        return in_array($status, ['approved', 'pending', 'prepared'], true)
            ? $status
            : 'approved';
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
