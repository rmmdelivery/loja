<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreCheckoutRequest;
use App\Services\CheckoutService;
use App\Support\Tenancy\TenantContext;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly TenantContext $tenantContext
    )
    {
    }

    public function store(StoreCheckoutRequest $request)
    {
        $user = $request->user();

        $cart = session('cart');
        abort_if(!$cart, 400, 'Carrinho vazio.');

        try {
            $order = $this->checkoutService->createOrderFromCart(
                $this->tenantContext,
                $user,
                $cart,
                $request->validated()
            );
        } catch (InvalidArgumentException $exception) {
            abort(400, $exception->getMessage());
        }

        session()->forget('cart');

        return redirect()->route('pix.show', $order);
    }
}
