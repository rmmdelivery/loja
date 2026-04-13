<?php

namespace App\Domain\Orders;

final class OrderDomain
{
    /**
     * Regra de gerenciamento operacional de fulfillment com base no status de pagamento.
     */
    public function resolveManagerFulfillment(
        string $currentStatus,
        string $currentFulfillment,
        string $nextStatus,
        ?string $requestedFulfillment
    ): string {
        if ($nextStatus === 'pending') {
            return 'aguardando';
        }

        if ($nextStatus === 'cancelled') {
            return 'cancelado';
        }

        if ($nextStatus !== 'paid') {
            return $requestedFulfillment ?: $currentFulfillment;
        }

        if (!$requestedFulfillment || $requestedFulfillment === 'aguardando') {
            return 'separacao';
        }

        return $requestedFulfillment;
    }

    public function canRenderPix(string $status): bool
    {
        return in_array($status, ['pending', 'paid'], true);
    }

    public function canConfirmPayment(string $status): bool
    {
        return $status === 'pending';
    }

    public function normalizeTotal(float $total): float
    {
        return round(max(0, $total), 2);
    }

    public function nextFulfillmentStatusOnPaid(): string
    {
        return 'separacao';
    }
}
