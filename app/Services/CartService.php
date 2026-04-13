<?php

namespace App\Services;

use App\Domain\Cart\CartDomain;
use Illuminate\Database\Eloquent\Model;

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
    public function add(Model $item, int $qty): array
    {
        $qty = $this->domain->normalizeAddQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        // Suporta tanto Product quanto Beverage
        $stock = $item->stock ?? 999; // Bebidas não têm stock, assumir ilimitado
        
        $line = $items[$item->id] ?? [
            'id' => $item->id,
            'name' => $item->name,
            'price' => (float) $item->price,
            'image' => $item->cover_url,
            'qty' => 0,
        ];

        $line['qty'] = $this->domain->applyStockLimit(
            (int) $line['qty'] + $qty,
            $stock
        );

        $items[$item->id] = $line;

        $cart = $this->domain->recalculate($items);
        session(['cart' => $cart]);

        return $cart;
    }

    /**
     * @return array{items: array<int, array{id:int,name:string,price:float,image:?string,qty:int}>, subtotal: float, count: int}
     */
    public function update(Model $item, int $qty): array
    {
        $qty = $this->domain->normalizeUpdateQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        if (isset($items[$item->id])) {
            if ($qty === 0) {
                unset($items[$item->id]);
            } else {
                $stock = $item->stock ?? 999; // Bebidas não têm stock
                $items[$item->id]['qty'] = $this->domain->applyStockLimit($qty, $stock);
            }
        }

        $cart = $this->domain->recalculate($items);
        session(['cart' => $cart]);

        return $cart;
    }

    public function remove(Model $item): void
    {
        $cart = $this->getCart();
        $items = $cart['items'];

        unset($items[$item->id]);

        $cart = $this->domain->recalculate($items);
        session(['cart' => $cart]);
    }

    public function clear(): void
    {
        session()->forget('cart');
    }
}
