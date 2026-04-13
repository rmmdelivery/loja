<?php

namespace App\Services;

use App\Domain\Orders\OrderDomain;
use App\Models\Order;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerOrderService
{
    public function __construct(private readonly OrderDomain $domain)
    {
    }

    public function listByUser(TenantContext $tenantContext): LengthAwarePaginator
    {
        $tenantUserId = $this->resolveTenantUserId($tenantContext);

        return Order::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->where('user_id', $tenantUserId)
            ->with(['tickets' => function ($query): void {
                $query->latest()->limit(1);
            }])
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function createBasicOrder(TenantContext $tenantContext, float $total): Order
    {
        $tenantUserId = $this->resolveTenantUserId($tenantContext);

        return Order::create([
            'organization_id' => $tenantContext->organizationId(),
            'unit_id' => $tenantContext->unitId(),
            'user_id' => $tenantUserId,
            'total' => $this->domain->normalizeTotal($total),
            'status' => 'novo',
        ]);
    }

    public function findByTrackingCode(TenantContext $tenantContext, string $code): Order
    {
        $tenantUserId = $this->resolveTenantUserId($tenantContext);

        return Order::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->where('user_id', $tenantUserId)
            ->where('tracking_code', $code)
            ->firstOrFail();
    }

    public function loadDetails(TenantContext $tenantContext, Order $order): Order
    {
        $tenantUserId = $this->resolveTenantUserId($tenantContext);

        if ((int) $order->organization_id !== $tenantContext->organizationId() ||
            (int) $order->unit_id !== $tenantContext->unitId() ||
            (int) $order->user_id !== $tenantUserId) {
            throw new AuthorizationException('Pedido fora do tenant atual.');
        }

        return $order->load(['items.product']);
    }

    private function resolveTenantUserId(TenantContext $tenantContext): int
    {
        $userId = $tenantContext->userId();
        if ($userId === null) {
            throw new AuthorizationException('TenantContext nao resolvido para o usuario autenticado.');
        }

        return $userId;
    }
}
