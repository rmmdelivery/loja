<?php

namespace App\Domain\Pricing;

final class PricingSnapshot
{
    public readonly string $hash;
    public readonly string $signature;
    public readonly string $keyId;

    /**
     * @param array<int, array{id: int, qty: int, unit_price: float, line_total: float}> $lines
     */
    public function __construct(
        public readonly array  $lines,
        public readonly float  $subtotal,
        public readonly float  $discount,
        public readonly float  $total,
        string $keyId,
        string $signingSecret,
    ) {
        $this->keyId     = $keyId;
        $this->hash      = $this->computeHash();
        $this->signature = hash_hmac('sha256', $this->hash . '|' . $keyId, $signingSecret);
    }

    /**
     * Verifica integridade e autenticidade do snapshot.
     */
    public function verify(string $signingSecret): bool
    {
        $expected = hash_hmac('sha256', $this->hash . '|' . $this->keyId, $signingSecret);

        return hash_equals($this->signature, $expected);
    }

    private function computeHash(): string
    {
        $payload = json_encode([
            'lines'    => $this->lines,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'total'    => $this->total,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $payload);
    }
}
