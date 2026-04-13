<?php

namespace App\Domain\Pricing;

final class PricingEngine
{
    /**
     * Calcula linhas, subtotal e total a partir de um PricingRequest.
     *
     * @return array{lines: array<int, array{id: int, qty: int, unit_price: float, line_total: float}>, subtotal: float, total: float}
     */
    public function calculate(PricingRequest $request): array
    {
        $lines = [];
        $subtotal = 0.0;

        foreach ($request->items as $item) {
            $price = max(0.0, (float) ($item['unit_price'] ?? 0));
            $qty = max(0, (int) ($item['qty'] ?? 0));
            $lineTotal = round($price * $qty, 2);

            $lines[] = [
                'id'         => (int) $item['id'],
                'qty'        => $qty,
                'unit_price' => $price,
                'line_total' => $lineTotal,
            ];

            $subtotal += $lineTotal;
        }

        $subtotal = round($subtotal, 2);
        $discount = max(0.0, round($request->discount, 2));
        $total    = round(max(0.0, $subtotal - $discount), 2);

        return [
            'lines'    => $lines,
            'subtotal' => $subtotal,
            'total'    => $total,
        ];
    }
}
