<?php

namespace App\Services;

use App\Domain\Orders\OrderDomain;
use App\Models\Order;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ManagerOrderService
{
    public function __construct(
        private readonly OrderDomain $domain,
        private readonly MercadoPagoService $mercadoPagoService,
    ) {}

    /**
     * @param array{q?: ?string, status?: ?string, fulfillment?: ?string} $filters
     */
    public function list(array $filters, int $organizationId, int $unitId): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? null;
        $fulfillment = $filters['fulfillment'] ?? null;

        $orders = Order::query()
            ->tenant($organizationId, $unitId)
            ->with(['user', 'payment', 'unit.organization'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($subQuery) use ($q): void {
                    $subQuery->where('id', (int) $q)
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_email', 'like', "%{$q}%")
                        ->orWhere('tracking_code', 'like', "%{$q}%");
                });
            })
            ->when($status, function ($query) use ($status): void {
                $normalizedStatus = Order::normalizePaymentStatus((string) $status);

                if ($normalizedStatus === '') {
                    return;
                }

                $query->where(function ($paymentQuery) use ($normalizedStatus): void {
                    $paymentQuery->where('payment_status', $normalizedStatus)
                        ->orWhereHas('payment', fn($builder) => $builder->where('status', $normalizedStatus));

                    if ($normalizedStatus === 'approved') {
                        $paymentQuery->orWhere('status', 'paid');
                    }

                    if ($normalizedStatus === 'pending') {
                        $paymentQuery->orWhere('status', 'pending');
                    }

                    if ($normalizedStatus === 'cancelled') {
                        $paymentQuery->orWhere('status', 'cancelled');
                    }
                });
            })
            ->when($fulfillment, fn($query) => $query->where('fulfillment_status', $fulfillment))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $orders->getCollection()
            ->filter(fn(Order $order): bool => $this->shouldReconcile($order))
            ->each(function (Order $order): void {
                $this->mercadoPagoService->reconcileOrderPayment($order);
            });

        return $orders;
    }

    /**
     * @return array{total:int,reconciled:int,unchanged:int,failed:int}
     */
    public function reconcilePendingPayments(int $organizationId, int $unitId, int $limit = 50): array
    {
        $orders = Order::query()
            ->tenant($organizationId, $unitId)
            ->with(['payment', 'unit.organization'])
            ->whereNotNull('mercado_pago_payment_id')
            ->whereHas('payment')
            ->latest()
            ->limit(max(1, $limit))
            ->get()
            ->filter(fn(Order $order): bool => $this->shouldReconcile($order))
            ->values();

        $summary = [
            'total' => $orders->count(),
            'reconciled' => 0,
            'unchanged' => 0,
            'failed' => 0,
        ];

        foreach ($orders as $order) {
            try {
                if ($this->mercadoPagoService->reconcileOrderPayment($order)) {
                    $summary['reconciled']++;
                } else {
                    $summary['unchanged']++;
                }
            } catch (\Throwable) {
                $summary['failed']++;
            }
        }

        return $summary;
    }

    /**
     * @param array{fulfillment_status?: ?string, producao?: ?string, tracking_code?: ?string} $data
     */
    public function update(Order $order, array $data, int $organizationId, int $unitId): void
    {
        if ((int) $order->organization_id !== $organizationId || (int) $order->unit_id !== $unitId) {
            throw new DomainException('Pedido fora da unidade atual.');
        }

        // Status de pagamento/ordem vem apenas do fluxo de integracao (Mercado Pago + reconciliacao).
        $nextStatus = (string) $order->status;
        $requestedFulfillment = $data['fulfillment_status'] ?? $order->fulfillment_status;
        $nextFulfillment = $this->domain->resolveManagerFulfillment(
            currentStatus: (string) $order->status,
            currentFulfillment: (string) $order->fulfillment_status,
            nextStatus: $nextStatus,
            requestedFulfillment: $requestedFulfillment ? (string) $requestedFulfillment : null
        );

        $currentProducao = (string) ($order->producao ?? 'aguardando');
        $nextProducao = (string) ($data['producao'] ?? $currentProducao);
        $producaoPreparadoAt = $order->producao_preparado_at;

        if ($nextProducao === 'preparado' && $currentProducao !== 'preparado') {
            $producaoPreparadoAt = now();
        }

        $order->update([
            'status' => $nextStatus,
            'fulfillment_status' => $nextFulfillment,
            'producao' => $nextProducao,
            'producao_preparado_at' => $producaoPreparadoAt,
            'tracking_code' => $data['tracking_code'] ?? $order->tracking_code,
        ]);
    }

    private function shouldReconcile(Order $order): bool
    {
        $paymentStatus = Order::normalizePaymentStatus((string) ($order->payment?->status ?? ''));
        $orderPaymentStatus = Order::normalizePaymentStatus((string) $order->payment_status);

        return filled($order->mercado_pago_payment_id)
            && $order->payment !== null
            && (
                in_array($paymentStatus, ['pending', 'in_process', ''], true)
                || in_array($orderPaymentStatus, ['pending', 'in_process', ''], true)
                || (string) $order->status === 'pending'
            );
    }
}
