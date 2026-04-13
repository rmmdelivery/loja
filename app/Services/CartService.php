<?php

namespace App\Services;

use App\Domain\Cart\CartDomain;
use App\Models\Product;

class CartService
{
    public function __construct(private readonly CartDomain $domain)
    {
    }

    /**
     * @return array{items: array<int, array{id:int,name:string,price:float,image:?string,qty:int}>, subtotal: float, count: int}
     */
    public function getCart(): array
    {
        return session('cart', ['items' => [], 'subtotal' => 0.0, 'count' => 0]);
    }

    /**
     * @return array{items: array<int, array{id:int,name:string,price:float,image:?string,qty:int}>, subtotal: float, count: int}
     */
    public function add(Product $product, int $qty): array
    {
        $qty = $this->domain->normalizeAddQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        $line = $items[$product->id] ?? [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'image' => $product->cover_url,
            'qty' => 0,
        ];

        $line['qty'] = $this->domain->applyStockLimit(
            (int) $line['qty'] + $qty,
            $product->stock
        );

        $items[$product->id] = $line;

        $cart = $this->domain->recalculate($items);
        session(['cart' => $cart]);

        return $cart;
    }

    /**
     * @return array{items: array<int, array{id:int,name:string,price:float,image:?string,qty:int}>, subtotal: float, count: int}
     */
    public function update(Product $product, int $qty): array
    {
        $qty = $this->domain->normalizeUpdateQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        if (isset($items[$product->id])) {
            if ($qty === 0) {
                unset($items[$product->id]);
            } else {
                $items[$product->id]['qty'] = $this->domain->applyStockLimit($qty, $product->stock);
            }
        }

        $cart = $this->domain->recalculate($items);
        session(['cart' => $cart]);

        return $cart;
    }

    public function remove(Product $product): void
    {
        $cart = $this->getCart();
        $items = $cart['items'];

        unset($items[$product->id]);

        $cart = $this->domain->recalculate($items);
        session(['cart' => $cart]);
    }

    public function clear(): void
    {
        session()->forget('cart');
    }
}
