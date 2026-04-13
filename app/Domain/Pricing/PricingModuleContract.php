<?php

namespace App\Domain\Pricing;

interface PricingModuleContract
{
    public function quote(PricingRequest $request): PricingSnapshot;
}
