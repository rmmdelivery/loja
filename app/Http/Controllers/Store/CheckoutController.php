<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreCheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Support\Tenancy\TenantContext;
use InvalidArgumentException;
use App\Models\DailyPromotion;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly CartService $cartService,
        private readonly TenantContext $tenantContext
    )
    {
    }

    public function store(StoreCheckoutRequest $request)
        {
            $user = $request->user();

            $cart = $this->cartService->getCart();
            abort_if(empty($cart['items']), 400, 'Carrinho vazio.');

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

            $this->cartService->clear();
            session()->forget(['checkout_cart', 'checkout_cart_expires_at']);

            return redirect()->route('pix.show', $order);
        }

        public function comboDirectCheckout(Request $request)
    {
        $user = $request->user();

            $promotion = DailyPromotion::query()
                ->where('organization_id', $this->tenantContext->organizationId())
                ->where('unit_id', $this->tenantContext->unitId())
                ->where('promotion_date', now()->toDateString())
                ->where('active', true)
                ->with([
                    'products' => fn ($q) => $q
                        ->tenant($this->tenantContext->organizationId(), $this->tenantContext->unitId())
                        ->where('active', true),
                    'beverages' => fn ($q) => $q
                        ->tenant($this->tenantContext->organizationId(), $this->tenantContext->unitId())
                        ->where('active', true),
                ])
                ->first();

            if (! $promotion || ! $promotion->combo_price) {
                return redirect()->route('home')->with('error', 'Combo indisponível no momento.');
            }

            $product  = $promotion->products->first();
            $beverage = $promotion->beverages->first();

            if (! $product || ! $beverage) {
                return redirect()->route('home')->with('error', 'Configure produto e bebida na promoção do dia.');
            }

            $comboName = sprintf(
                'Combo do Dia: %s + %s %s',
                $product->name,
                $beverage->brand,
                $beverage->name
            );

            $cart = [
                'items' => [
                    (string) $product->id => [
                        'id'    => $product->id,
                        'name'  => $comboName,
                        'price' => (float) $promotion->combo_price,
                        'qty'   => 1,
                    ],
                ],
            ];

        try {
            $order = $this->checkoutService->createOrderFromCart(
                $this->tenantContext,
                $user,
                $cart,
                    ['name' => $user->name, 'email' => $user->email]
            );
        } catch (InvalidArgumentException $exception) {
            abort(400, $exception->getMessage());
        }

        return redirect()->route('pix.show', $order);
    }

    public function startComboCheckout()
    {
        $promotion = DailyPromotion::query()
            ->where('organization_id', $this->tenantContext->organizationId())
            ->where('unit_id', $this->tenantContext->unitId())
            ->where('promotion_date', now()->toDateString())
            ->where('active', true)
            ->with([
                'products' => fn ($q) => $q
                    ->tenant($this->tenantContext->organizationId(), $this->tenantContext->unitId())
                    ->where('active', true),
                'beverages' => fn ($q) => $q
                    ->tenant($this->tenantContext->organizationId(), $this->tenantContext->unitId())
                    ->where('active', true),
            ])
            ->first();

        if (! $promotion || ! $promotion->combo_price) {
            return redirect()->route('home')->with('error', 'Combo indisponível no momento.');
        }

        $product = $promotion->products->first();
        $beverage = $promotion->beverages->first();

        if (! $product || ! $beverage) {
            return redirect()->route('home')->with('error', 'Configure produto e bebida na promoção do dia.');
        }

        $lineKey = 'combo-' . $promotion->id;
        $comboName = sprintf(
            'Combo do Dia: %s + %s %s',
            $product->name,
            $beverage->brand,
            $beverage->name
        );

        $comboCart = [
            'items' => [
                $lineKey => [
                    'id' => (int) $product->id,
                    'name' => $comboName,
                    'price' => (float) $promotion->combo_price,
                    'image' => $product->cover_url,
                    'qty' => 1,
                ],
            ],
            'subtotal' => (float) $promotion->combo_price,
            'count' => 1,
        ];

        session([
            'cart' => $comboCart,
            'checkout_cart' => $comboCart,
        ]);

        return redirect()->route('checkout.customer.create');
    }
}
