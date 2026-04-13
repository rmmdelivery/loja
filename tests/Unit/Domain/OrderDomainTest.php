<?php

use App\Domain\Orders\OrderDomain;

it('normalizes total with floor zero and two decimals', function () {
    $domain = new OrderDomain();

    expect($domain->normalizeTotal(-10.55))->toBe(0.0)
        ->and($domain->normalizeTotal(10.556))->toBe(10.56);
});

it('allows pix rendering only for pending and paid', function () {
    $domain = new OrderDomain();

    expect($domain->canRenderPix('pending'))->toBeTrue()
        ->and($domain->canRenderPix('paid'))->toBeTrue()
        ->and($domain->canRenderPix('cancelled'))->toBeFalse();
});

it('resolves fulfillment by status for manager flow', function () {
    $domain = new OrderDomain();

    expect($domain->resolveManagerFulfillment('pending', 'aguardando', 'paid', null))->toBe('separacao')
        ->and($domain->resolveManagerFulfillment('paid', 'separacao', 'pending', 'entregue'))->toBe('aguardando')
        ->and($domain->resolveManagerFulfillment('paid', 'separacao', 'cancelled', 'entregue'))->toBe('cancelado')
        ->and($domain->resolveManagerFulfillment('paid', 'separacao', 'paid', 'em_transito'))->toBe('em_transito');
});
