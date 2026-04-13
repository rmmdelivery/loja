<?php

use App\Domain\Pricing\PricingEngine;
use App\Domain\Pricing\PricingModule;
use App\Domain\Pricing\PricingModuleContract;
use App\Domain\Pricing\PricingRequest;
use App\Domain\Pricing\PricingSnapshot;
use Illuminate\Support\Facades\File;

it('pricing service provider is registered in bootstrap providers', function () {
    $providers = File::get(base_path('bootstrap/providers.php'));

    expect($providers)->toContain('App\\Providers\\PricingServiceProvider::class');
});

it('PricingModuleContract is bound in the container', function () {
    $module = app(PricingModuleContract::class);

    expect($module)->toBeInstanceOf(PricingModuleContract::class);
});

it('PricingModule implements PricingModuleContract', function () {
    expect(class_implements(PricingModule::class))->toHaveKey(PricingModuleContract::class);
});

it('PricingSnapshot hash is deterministic for identical inputs', function () {
    $engine = new PricingEngine();
    $req    = new PricingRequest([['id' => 1, 'qty' => 2, 'unit_price' => 50.0]]);

    $calc  = $engine->calculate($req);
    $snap1 = new PricingSnapshot($calc['lines'], $calc['subtotal'], 0.0, $calc['total'], 'v1', 'test-secret');
    $snap2 = new PricingSnapshot($calc['lines'], $calc['subtotal'], 0.0, $calc['total'], 'v1', 'test-secret');

    expect($snap1->hash)->toBe($snap2->hash);
});

it('PricingSnapshot signature is verifiable', function () {
    $snapshot = new PricingSnapshot(
        lines:         [['id' => 1, 'qty' => 1, 'unit_price' => 99.0, 'line_total' => 99.0]],
        subtotal:      99.0,
        discount:      0.0,
        total:         99.0,
        keyId:         'v1',
        signingSecret: 'archflow-secret',
    );

    expect($snapshot->verify('archflow-secret'))->toBeTrue()
        ->and($snapshot->verify('wrong-secret'))->toBeFalse();
});

it('PricingSnapshot carries keyId for rotation support', function () {
    $snap = new PricingSnapshot([], 0.0, 0.0, 0.0, 'v2', 'secret');

    expect($snap->keyId)->toBe('v2');
});

it('CheckoutService depends on PricingModuleContract', function () {
    $source = File::get(base_path('app/Services/CheckoutService.php'));

    expect($source)->toContain('PricingModuleContract');
});

it('EventHandlerRegistry is bound in the container', function () {
    $registry = app(\App\Support\DomainEvents\EventHandlerRegistry::class);

    expect($registry)->toBeInstanceOf(\App\Support\DomainEvents\EventHandlerRegistry::class);
});

it('EventDispatcher is bound in the container', function () {
    $dispatcher = app(\App\Support\DomainEvents\EventDispatcher::class);

    expect($dispatcher)->toBeInstanceOf(\App\Support\DomainEvents\EventDispatcher::class);
});
