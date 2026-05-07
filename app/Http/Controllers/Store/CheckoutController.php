<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreCheckoutRequest;
use App\Models\Beverage;
use App\Models\DailyPromotion;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Support\Tenancy\TenantContext;
use InvalidArgumentException;
use Illuminate\Http\Request;
use NumberFormatter;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly CartService $cartService,
        private readonly TenantContext $tenantContext
    ) {}

    public function store(StoreCheckoutRequest $request)
    {
        $user = $request->user();

        if ($recoverableOrder = $this->recoverPendingOrderFromSession($request)) {
            return redirect()->route('payment.checkout', $recoverableOrder);
        }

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
        session(['checkout_last_order_id' => $order->id]);

        return redirect()->route('payment.checkout', $order);
    }

    public function comboDirectCheckout(Request $request)
    {
        $user = $request->user();

        if ($recoverableOrder = $this->recoverPendingOrderFromSession($request)) {
            return redirect()->route('payment.checkout', $recoverableOrder);
        }

        $promotion = DailyPromotion::query()
            ->where('organization_id', $this->tenantContext->organizationId())
            ->where('unit_id', $this->tenantContext->unitId())
            ->where('active', true)
            ->forCurrentPeriod()
            ->with([
                'products' => fn($q) => $q
                    ->tenant($this->tenantContext->organizationId(), $this->tenantContext->unitId())
                    ->where('active', true)
                    ->wherePivot('organization_id', $this->tenantContext->organizationId())
                    ->wherePivot('unit_id', $this->tenantContext->unitId()),
                'beverages' => fn($q) => $q
                    ->tenant($this->tenantContext->organizationId(), $this->tenantContext->unitId())
                    ->where('active', true)
                    ->wherePivot('organization_id', $this->tenantContext->organizationId())
                    ->wherePivot('unit_id', $this->tenantContext->unitId()),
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
            'Combo do Dia: %s + %s',
            $product->name,
            $this->formatComboBeverageLabel($beverage)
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

        session(['checkout_last_order_id' => $order->id]);

        return redirect()->route('payment.checkout', $order);
    }

    public function startComboCheckout()
    {
        $promotion = DailyPromotion::query()
            ->where('organization_id', $this->tenantContext->organizationId())
            ->where('unit_id', $this->tenantContext->unitId())
            ->where('active', true)
            ->forCurrentPeriod()
            ->with([
                'products' => fn($q) => $q
                    ->tenant($this->tenantContext->organizationId(), $this->tenantContext->unitId())
                    ->where('active', true)
                    ->wherePivot('organization_id', $this->tenantContext->organizationId())
                    ->wherePivot('unit_id', $this->tenantContext->unitId()),
                'beverages' => fn($q) => $q
                    ->tenant($this->tenantContext->organizationId(), $this->tenantContext->unitId())
                    ->where('active', true)
                    ->wherePivot('organization_id', $this->tenantContext->organizationId())
                    ->wherePivot('unit_id', $this->tenantContext->unitId()),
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
            'Combo do Dia: %s + %s',
            $product->name,
            $this->formatComboBeverageLabel($beverage)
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

    private function normalizeComboBeverageName(string $brand, string $name): string
    {
        $brand = trim($brand);
        $name = trim($name);

        if ($brand === '' || $name === '') {
            return $name;
        }

        $pattern = '/^' . preg_quote($brand, '/') . '[\s\-:]+/iu';
        $normalizedName = preg_replace($pattern, '', $name);
        $normalizedName = is_string($normalizedName) ? trim($normalizedName) : $name;

        return $normalizedName !== '' ? $normalizedName : $name;
    }

    private function formatComboBeverageLabel(Beverage $beverage): string
    {
        $name = $this->normalizeComboBeverageName((string) $beverage->brand, (string) $beverage->name);
        $packageType = $this->formatComboPackageType((string) $beverage->package_type);
        $volume = $this->formatComboVolume((int) ($beverage->volume_ml ?? 0));

        return trim(implode(' ', array_filter([$name, $packageType, $volume])));
    }

    private function formatComboPackageType(string $packageType): string
    {
        return match (trim($packageType)) {
            'lata' => 'Lata',
            'garrafa' => 'Garrafa',
            'long_neck' => 'Long neck',
            'pet' => 'Garrafa PET',
            default => '',
        };
    }

    private function formatComboVolume(int $volumeMl): string
    {
        if ($volumeMl <= 0) {
            return '';
        }

        if ($volumeMl >= 1000) {
            $liters = $volumeMl / 1000;
            $formatted = class_exists(NumberFormatter::class)
                ? NumberFormatter::create('pt_BR', NumberFormatter::DECIMAL)
                : null;

            if ($formatted) {
                $formatted->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 0);
                $formatted->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 2);

                return trim($formatted->format($liters) . ' L');
            }

            return rtrim(rtrim(number_format($liters, 2, '.', ''), '0'), '.') . ' L';
        }

        return $volumeMl . ' ml';
    }

    private function recoverPendingOrderFromSession(Request $request): ?Order
    {
        $lastOrderId = (int) $request->session()->get('checkout_last_order_id', 0);

        if ($lastOrderId <= 0) {
            return null;
        }

        $order = Order::query()
            ->whereKey($lastOrderId)
            ->where('organization_id', $this->tenantContext->organizationId())
            ->where('unit_id', $this->tenantContext->unitId())
            ->where('status', 'pending')
            ->whereIn('payment_status', ['pending', 'in_process'])
            ->first();

        if (! $order) {
            return null;
        }

        $userId = $request->user()?->id;

        if ($userId !== null && (int) ($order->user_id ?? 0) !== (int) $userId) {
            return null;
        }

        return $order;
    }
}
