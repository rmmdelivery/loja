<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddCartItemRequest;
use App\Http\Requests\Store\UpdateCartItemRequest;
use App\Models\Product;
use App\Models\Beverage;
use App\Services\CartService;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService)
    {
    }

    public function index()
    {
        $cart = $this->cartService->getCart();

        return view('cart.index', compact('cart'));
    }

    public function add(AddCartItemRequest $request, string $produto)
    {
        // Tenta carregar como Product primeiro, depois como Beverage
        $item = Product::find($produto) ?? Beverage::find($produto);
        
        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }
        
        $this->cartService->add($item, (int) $request->validated('qty', 1));

        $itemType = $item instanceof Beverage ? 'Bebida' : 'Produto';
        return redirect()->route('cart.index')->with('status', $itemType . ' adicionado ao carrinho.');
    }

    public function update(UpdateCartItemRequest $request, string $produto)
    {
        // Tenta carregar como Product primeiro, depois como Beverage
        $item = Product::find($produto) ?? Beverage::find($produto);
        
        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }
        
        $this->cartService->update($item, (int) $request->validated('qty'));

        return back();
    }

    public function remove(string $produto)
    {
        // Tenta carregar como Product primeiro, depois como Beverage
        $item = Product::find($produto) ?? Beverage::find($produto);
        
        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }
        
        $this->cartService->remove($item);

        return back();
    }

    public function clear()
    {
        $this->cartService->clear();

        return back();
    }
}
