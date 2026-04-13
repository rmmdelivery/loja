<?php

namespace App\Providers;

use App\Domain\Pricing\PricingEngine;
use App\Domain\Pricing\PricingModule;
use App\Domain\Pricing\PricingModuleContract;
use Illuminate\Support\ServiceProvider;

class PricingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PricingModuleContract::class, function (): PricingModuleContract {
            return new PricingModule(
                engine:        new PricingEngine(),
                keyId:         (string) config('pricing.key_id', 'v1'),
                signingSecret: (string) config('pricing.signing_secret', config('app.key', '')),
            );
        });
    }
}
