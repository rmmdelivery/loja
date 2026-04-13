<?php

use App\Domain\Pricing\PricingEngine;
use App\Domain\Pricing\PricingModule;
use App\Domain\Pricing\PricingRequest;
use App\Domain\Pricing\PricingSnapshot;

describe('PricingEngine', function () {
    it('calculates line totals and subtotal correctly', function () {
        $engine = new PricingEngine();

        $request = new PricingRequest([
            ['id' => 1, 'qty' => 2, 'unit_price' => 10.0],
            ['id' => 2, 'qty' => 1, 'unit_price' => 5.50],
        ]);

        $result = $engine->calculate($request);

        expect($result['lines'][0]['line_total'])->toBe(20.0)
            ->and($result['lines'][1]['line_total'])->toBe(5.50)
            ->and($result['subtotal'])->toBe(25.50)
            ->and($result['total'])->toBe(25.50);
    });

    it('applies discount to total', function () {
        $engine  = new PricingEngine();
        $request = new PricingRequest(
            [['id' => 1, 'qty' => 1, 'unit_price' => 100.0]],
            discount: 15.0,
        );

        $result = $engine->calculate($request);

        expect($result['subtotal'])->toBe(100.0)
            ->and($result['total'])->toBe(85.0);
    });

    it('floors negative totals to zero', function () {
        $engine  = new PricingEngine();
        $request = new PricingRequest(
            [['id' => 1, 'qty' => 1, 'unit_price' => 10.0]],
            discount: 50.0,
        );

        $result = $engine->calculate($request);

        expect($result['total'])->toBe(0.0);
    });

    it('ignores negative unit prices', function () {
        $engine  = new PricingEngine();
        $request = new PricingRequest(
            [['id' => 1, 'qty' => 2, 'unit_price' => -5.0]],
        );

        $result = $engine->calculate($request);

        expect($result['lines'][0]['line_total'])->toBe(0.0)
            ->and($result['total'])->toBe(0.0);
    });
});

describe('PricingSnapshot', function () {
    it('hash is deterministic for same input', function () {
        $snap1 = new PricingSnapshot(
            lines:         [['id' => 1, 'qty' => 2, 'unit_price' => 10.0, 'line_total' => 20.0]],
            subtotal:      20.0,
            discount:      0.0,
            total:         20.0,
            keyId:         'v1',
            signingSecret: 'secret',
        );

        $snap2 = new PricingSnapshot(
            lines:         [['id' => 1, 'qty' => 2, 'unit_price' => 10.0, 'line_total' => 20.0]],
            subtotal:      20.0,
            discount:      0.0,
            total:         20.0,
            keyId:         'v1',
            signingSecret: 'secret',
        );

        expect($snap1->hash)->toBe($snap2->hash)
            ->and($snap1->signature)->toBe($snap2->signature);
    });

    it('signature is verifiable with correct secret', function () {
        $snap = new PricingSnapshot(
            lines:         [['id' => 1, 'qty' => 1, 'unit_price' => 50.0, 'line_total' => 50.0]],
            subtotal:      50.0,
            discount:      0.0,
            total:         50.0,
            keyId:         'v1',
            signingSecret: 'my-secret',
        );

        expect($snap->verify('my-secret'))->toBeTrue();
    });

    it('verify returns false with wrong secret', function () {
        $snap = new PricingSnapshot(
            lines:         [['id' => 1, 'qty' => 1, 'unit_price' => 50.0, 'line_total' => 50.0]],
            subtotal:      50.0,
            discount:      0.0,
            total:         50.0,
            keyId:         'v1',
            signingSecret: 'correct-secret',
        );

        expect($snap->verify('wrong-secret'))->toBeFalse();
    });

    it('carries keyId for rotation support', function () {
        $snap = new PricingSnapshot([], 0.0, 0.0, 0.0, 'v2', 'secret');

        expect($snap->keyId)->toBe('v2');
    });
});

describe('PricingModule', function () {
    it('quotes correctly and returns a PricingSnapshot', function () {
        $module = new PricingModule(new PricingEngine(), 'v1', 'secret');

        $snapshot = $module->quote(new PricingRequest([
            ['id' => 10, 'qty' => 3, 'unit_price' => 20.0],
        ]));

        expect($snapshot)->toBeInstanceOf(PricingSnapshot::class)
            ->and($snapshot->total)->toBe(60.0)
            ->and($snapshot->verify('secret'))->toBeTrue();
    });

    it('quote is reproducible (same input yields same hash)', function () {
        $module  = new PricingModule(new PricingEngine(), 'v1', 'secret');
        $request = new PricingRequest([['id' => 1, 'qty' => 2, 'unit_price' => 15.0]]);

        $snap1 = $module->quote($request);
        $snap2 = $module->quote($request);

        expect($snap1->hash)->toBe($snap2->hash);
    });
});
