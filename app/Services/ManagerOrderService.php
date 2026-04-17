<?php

namespace App\Services;

use App\Domain\Orders\OrderDomain;
use App\Models\Order;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ManagerOrderService
{
    public function __construct(private readonly OrderDomain $domain)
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

        return Order::query()
            ->tenant($organizationId, $unitId)
            ->with(['user', 'payment'])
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
}
