<?php

namespace App\Domain\Pricing;

final class PricingRequest
{
    /**
     * @param array<int, array{id: int, qty: int, unit_price: float}> $items
     * @param float $discount Desconto global em valor absoluto (R$).
     */
    public function __construct(
        public readonly array $items,
        public readonly float $discount = 0.0,
    ) {
    }
}
