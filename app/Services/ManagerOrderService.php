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
    )
    {
    }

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
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($fulfillment, fn ($query) => $query->where('fulfillment_status', $fulfillment))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $orders->getCollection()
            ->filter(fn (Order $order): bool => $this->shouldReconcile($order))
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
            ->filter(fn (Order $order): bool => $this->shouldReconcile($order))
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
     * @param array{status?: ?string, fulfillment_status?: ?string, tracking_code?: ?string} $data
     */
    public function update(Order $order, array $data, int $organizationId, int $unitId): void
    {
        if ((int) $order->organization_id !== $organizationId || (int) $order->unit_id !== $unitId) {
            throw new DomainException('Pedido fora da unidade atual.');
        }

        $nextStatus = $data['status'] ?? $order->status;
        $requestedFulfillment = $data['fulfillment_status'] ?? $order->fulfillment_status;
        $nextFulfillment = $this->domain->resolveManagerFulfillment(
            currentStatus: (string) $order->status,
            currentFulfillment: (string) $order->fulfillment_status,
            nextStatus: (string) $nextStatus,
            requestedFulfillment: $requestedFulfillment ? (string) $requestedFulfillment : null
        );

        $order->update([
            'status' => $nextStatus,
            'fulfillment_status' => $nextFulfillment,
            'tracking_code' => $data['tracking_code'] ?? $order->tracking_code,
        ]);
    }

    private function shouldReconcile(Order $order): bool
    {
        $paymentStatus = (string) ($order->payment?->status ?? '');

        return filled($order->mercado_pago_payment_id)
            && $order->payment !== null
            && (
                in_array($paymentStatus, ['pending', 'in_process', ''], true)
                || in_array((string) $order->payment_status, ['pending', 'in_process', ''], true)
                || (string) $order->status === 'pending'
            );
    }
}
