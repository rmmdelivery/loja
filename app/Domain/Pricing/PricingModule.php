<?php

namespace App\Domain\Pricing;

final class PricingModule implements PricingModuleContract
{
    public function __construct(
        private readonly PricingEngine $engine,
        private readonly string        $keyId,
        private readonly string        $signingSecret,
    ) {
    }

    public function quote(PricingRequest $request): PricingSnapshot
    {
        $calc = $this->engine->calculate($request);

        return new PricingSnapshot(
            lines:         $calc['lines'],
            subtotal:      $calc['subtotal'],
            discount:      $request->discount,
            total:         $calc['total'],
            keyId:         $this->keyId,
            signingSecret: $this->signingSecret,
        );
    }
}
