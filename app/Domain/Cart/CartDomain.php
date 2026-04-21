<?php

namespace App\Domain\Cart;

final class CartDomain
{
    /**
     * @param array<int|string, array{id:int|string,name:string,price:float,image:?string,qty:int,type?:string}> $items
     * @return array{items: array<int|string, array{id:int|string,name:string,price:float,image:?string,qty:int,type?:string}>, subtotal: float, count: int}
     */
    public function recalculate(array $items): array
    {
        $subtotal = 0.0;
        $count = 0;

        foreach ($items as $item) {
            $qty = max(0, (int) ($item['qty'] ?? 0));
            $price = max(0, (float) ($item['price'] ?? 0));

            $subtotal += $price * $qty;
            $count += $qty;
        }

        return [
            'items' => $items,
            'subtotal' => round($subtotal, 2),
            'count' => $count,
        ];
    }

    public function normalizeAddQuantity(int $qty): int
    {
        return max(1, $qty);
    }

    public function normalizeUpdateQuantity(int $qty): int
    {
        return max(0, $qty);
    }

    public function applyStockLimit(int $qty, ?int $stock): int
    {
        $normalizedQty = max(0, $qty);

        if ($stock === null) {
            return $normalizedQty;
        }

        return min($normalizedQty, max(0, $stock));
    }
}
