<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddCartItemRequest;
use App\Http\Requests\Store\UpdateCartItemRequest;
use App\Models\Product;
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

    public function add(AddCartItemRequest $request, Product $produto)
    {
        $this->cartService->add($produto, (int) $request->validated('qty', 1));

        return redirect()->route('cart.index')->with('status', 'Produto adicionado ao carrinho.');
    }

    public function update(UpdateCartItemRequest $request, Product $produto)
    {
        $this->cartService->update($produto, (int) $request->validated('qty'));

        return back();
    }

    public function remove(Product $produto)
    {
        $this->cartService->remove($produto);

        return back();
    }

    public function clear()
    {
        $this->cartService->clear();

        return back();
    }
}
