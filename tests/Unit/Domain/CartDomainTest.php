<?php

use App\Domain\Cart\CartDomain;

it('normalizes add and update quantities', function () {
    $domain = new CartDomain();

    expect($domain->normalizeAddQuantity(0))->toBe(1)
        ->and($domain->normalizeUpdateQuantity(-4))->toBe(0)
        ->and($domain->normalizeUpdateQuantity(3))->toBe(3);
});

it('applies stock limit with fallback', function () {
    $domain = new CartDomain();

    expect($domain->applyStockLimit(5, 2))->toBe(2)
        ->and($domain->applyStockLimit(5, null))->toBe(5);
});

it('recalculates subtotal and count', function () {
    $domain = new CartDomain();

    $cart = $domain->recalculate([
        1 => ['id' => 1, 'name' => 'A', 'price' => 10.5, 'image' => null, 'qty' => 2],
        2 => ['id' => 2, 'name' => 'B', 'price' => 3.25, 'image' => null, 'qty' => 3],
    ]);

    expect($cart['subtotal'])->toBe(30.75)
        ->and($cart['count'])->toBe(5);
});
