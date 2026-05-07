<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Order;
use App\Services\AddressService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\DeliveryAreaService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class GuestCheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly CartService $cartService,
        private readonly AddressService $addressService,
        private readonly DeliveryAreaService $deliveryAreaService,
    ) {}

    public function create(Request $request): View
    {
        $tenantContext = app(TenantContext::class);

        $fullName = trim((string) $request->query('full_name', session('checkout_customer.full_name', '')));
        $phone = (string) $request->query('phone', session('checkout_customer.phone', ''));
        $fulfillmentMode = (string) $request->query('fulfillment_mode', session('checkout_customer.fulfillment_mode', 'delivery'));
        if (! in_array($fulfillmentMode, ['delivery', 'pickup'], true)) {
            $fulfillmentMode = 'delivery';
        }
        $addressAction = (string) $request->query('address_action', '');
        $phoneDigits = $this->onlyDigits($phone);
        $lookupAttempted = $request->hasAny(['full_name', 'phone']);
        $matchedAddress = null;
        $lookupError = null;
        $deliveryQuote = null;

        if ($lookupAttempted && ! $this->hasSearchableNameFragment($fullName)) {
            $lookupError = 'Informe nome ou sobrenome valido para localizar o cadastro.';
        } elseif ($fullName !== '' && in_array(strlen($phoneDigits), [10, 11], true)) {
            $matchedAddress = $this->findPreferredAddressByCustomer($tenantContext, $phoneDigits, $fullName);

            if ($matchedAddress) {
                $deliveryQuote = $this->deliveryAreaService->quoteForAddress($tenantContext, $matchedAddress);
            }
        }

        $cart = $this->resolveCheckoutCart();

        if (! is_array($cart) || empty($cart['items'])) {
            $cart = ['items' => [], 'count' => 0, 'subtotal' => 0];
        }

        return view('checkout.customer', [
            'cart' => $cart,
            'fullName' => $fullName,
            'phone' => $phone,
            'fulfillmentMode' => $fulfillmentMode,
            'addressAction' => $addressAction,
            'showAddressForm' => in_array($addressAction, ['register', 'edit'], true),
            'lookupAttempted' => $lookupAttempted,
            'lookupError' => $lookupError,
            'matchedAddress' => $matchedAddress,
            'deliveryQuote' => $deliveryQuote,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantContext = app(TenantContext::class);

        $cart = $this->resolveCheckoutCart();

        if (! is_array($cart) || empty($cart['items'])) {
            return redirect()->route('cart.index')->with('error', 'Seu carrinho expirou. Adicione o item novamente para continuar.');
        }

        $validated = $request->validate([
            'full_name' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $this->hasSearchableNameFragment((string) $value)) {
                        $fail('Informe nome ou sobrenome valido para continuar.');
                    }
                },
            ],
            'phone' => ['required', 'string', 'max:20'],
            'fulfillment_mode' => ['required', 'in:delivery,pickup'],
            'confirm_existing' => ['nullable', 'boolean'],
            'address_action' => ['nullable', 'in:register,edit'],
            'cep' => ['nullable', 'string', 'max:9'],
            'logradouro' => ['nullable', 'string', 'max:255'],
            'numero' => ['nullable', 'string', 'max:50'],
            'complemento' => ['nullable', 'string', 'max:255'],
            'bairro' => ['nullable', 'string', 'max:120'],
            'cidade' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'string', 'size:2'],
        ]);

        $phoneDigits = $this->onlyDigits($validated['phone']);
        $fulfillmentMode = (string) $validated['fulfillment_mode'];

        if (! in_array(strlen($phoneDigits), [10, 11], true)) {
            return back()->withErrors([
                'phone' => 'Informe o celular com DDD válido.',
            ])->withInput();
        }

        if ($fulfillmentMode === 'pickup') {
            $matchedAddress = $this->findPreferredAddressByCustomer($tenantContext, $phoneDigits, $validated['full_name']);

            if (! $matchedAddress) {
                return back()->withErrors([
                    'phone' => 'Localize um cadastro valido antes de escolher retirada no balcao.',
                ])->withInput();
            }

            return $this->finalizeOrder(
                $request,
                $tenantContext,
                $cart,
                null,
                [
                    'available' => true,
                    'fee' => 0,
                    'distance_km' => null,
                    'zone_radius_km' => null,
                ],
                'pickup',
                [
                    'full_name' => $validated['full_name'],
                    'phone' => $validated['phone'],
                ],
            );
        }

        $address = $this->findPreferredAddressByCustomer($tenantContext, $phoneDigits, $validated['full_name']);
        $addressByPhone = $this->findPreferredAddressByPhone($tenantContext, $phoneDigits);
        $addressState = strtoupper((string) ($validated['estado'] ?? $address?->estado ?? ''));

        $addressAction = (string) ($validated['address_action'] ?? '');
        $hasAnyAddressField = collect(['cep', 'logradouro', 'numero', 'bairro', 'cidade', 'estado'])
            ->contains(fn(string $field): bool => ! empty($validated[$field]));

        if (in_array($addressAction, ['register', 'edit'], true) || $hasAnyAddressField) {
            if ($addressByPhone && ! $address) {
                return back()->withErrors([
                    'phone' => 'Ja existe um endereco cadastrado para este telefone.',
                ])->withInput();
            }

            $hasCompleteAddress = collect(['cep', 'logradouro', 'numero', 'bairro', 'cidade', 'estado'])
                ->every(fn(string $field): bool => ! empty($validated[$field]));

            if (! $hasCompleteAddress) {
                return back()->withErrors([
                    'logradouro' => 'Preencha todos os campos do endereço para continuar.',
                ])->withInput();
            }

            $cepDigits = $this->onlyDigits((string) ($validated['cep'] ?? ''));

            if (strlen($cepDigits) !== 8) {
                return back()->withErrors([
                    'cep' => 'Informe um CEP válido (00000-000).',
                ])->withInput();
            }

            try {
                $address = DB::transaction(function () use ($request, $tenantContext, $validated, $address, $phoneDigits, $addressState) {
                    $resolvedState = strtoupper((string) ($addressState ?: ''));

                    if ($address) {
                        return $this->addressService->update($address, [
                            'user_id' => $request->user()?->id,
                            'full_name' => $validated['full_name'],
                            'phone' => $validated['phone'],
                            'phone_digits' => $phoneDigits,
                            'is_preferred' => true,
                            'is_alternative' => false,
                            'cep' => preg_replace('/(\d{5})(\d{3})/', '$1-$2', $this->onlyDigits((string) $validated['cep'])),
                            'logradouro' => $validated['logradouro'],
                            'numero' => $validated['numero'],
                            'complemento' => $validated['complemento'] ?? null,
                            'bairro' => $validated['bairro'],
                            'cidade' => $validated['cidade'],
                            'estado' => $resolvedState,
                        ]);
                    }

                    if ($resolvedState === '') {
                        return null;
                    }

                    Address::query()
                        ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                        ->where('phone_digits', $phoneDigits)
                        ->update(['is_preferred' => false]);

                    return $this->addressService->create([
                        'user_id' => $request->user()?->id,
                        'organization_id' => $tenantContext->organizationId(),
                        'unit_id' => $tenantContext->unitId(),
                        'full_name' => $validated['full_name'],
                        'phone' => $validated['phone'],
                        'phone_digits' => $phoneDigits,
                        'is_preferred' => true,
                        'is_alternative' => false,
                        'cep' => preg_replace('/(\d{5})(\d{3})/', '$1-$2', $this->onlyDigits((string) $validated['cep'])),
                        'logradouro' => $validated['logradouro'],
                        'numero' => $validated['numero'],
                        'complemento' => $validated['complemento'] ?? null,
                        'bairro' => $validated['bairro'],
                        'cidade' => $validated['cidade'],
                        'estado' => $resolvedState,
                    ]);
                });
            } catch (RuntimeException $exception) {
                return back()->withErrors([
                    'cep' => $exception->getMessage(),
                ])->withInput();
            }
        }

        if (! $address) {
            return back()->withErrors([
                'phone' => 'Nome e telefone nao conferem com um cadastro salvo.',
                'cep' => 'Nao foi possivel salvar sem uma UF ja existente para este cadastro.',
            ])->withInput();
        }

        $deliveryQuote = $this->deliveryAreaService->quoteForAddress($tenantContext, $address);

        if (! ($deliveryQuote['available'] ?? false)) {
            return back()->withErrors([
                'delivery' => (string) ($deliveryQuote['reason'] ?? 'Nao foi possivel calcular a entrega para este endereco.'),
            ])->withInput();
        }

        if (! in_array($addressAction, ['register', 'edit'], true) && ! $request->boolean('confirm_existing')) {
            return back()->withErrors([
                'confirm_existing' => 'Confirme que quer usar este cadastro para continuar.',
            ])->withInput();
        }

        return $this->finalizeOrder($request, $tenantContext, $cart, $address, $deliveryQuote, 'delivery');
    }

    private function finalizeOrder(
        Request $request,
        TenantContext $tenantContext,
        array $cart,
        ?Address $address,
        array $deliveryQuote,
        string $fulfillmentMode,
        array $pickupCustomer = [],
    ): RedirectResponse {
        if ($recoverableOrder = $this->recoverPendingOrderFromSession($request, $tenantContext)) {
            $allowed = session('guest_allowed_order_ids', []);
            $allowed[] = $recoverableOrder->id;

            session([
                'guest_allowed_order_ids' => array_values(array_unique($allowed)),
                'checkout_last_order_id' => $recoverableOrder->id,
            ]);

            return redirect()->route('payment.checkout', $recoverableOrder);
        }

        try {
            $customerName = $address?->full_name ?? (string) ($pickupCustomer['full_name'] ?? '');
            $customerPhone = $address?->phone ?? (string) ($pickupCustomer['phone'] ?? '');

            $deliverySnapshot = [
                'fulfillment_mode' => $fulfillmentMode,
                'full_name' => $customerName,
                'phone' => $customerPhone,
            ];

            if ($address) {
                $deliverySnapshot = array_merge($deliverySnapshot, [
                    'logradouro' => $address->logradouro,
                    'numero' => $address->numero,
                    'complemento' => $address->complemento,
                    'bairro' => $address->bairro,
                    'cidade' => $address->cidade,
                    'estado' => $address->estado,
                    'cep' => $address->cep,
                    'latitude' => $address->latitude,
                    'longitude' => $address->longitude,
                ]);
            }

            $order = $this->checkoutService->createOrderFromCart(
                $tenantContext,
                $request->user(),
                $cart,
                [
                    'name' => $customerName,
                    'email' => $request->user()?->email,
                    'phone' => $customerPhone,
                    'delivery_address_id' => $address?->id,
                    'delivery_quote' => $deliveryQuote,
                    'delivery_snapshot' => $deliverySnapshot,
                ]
            );
        } catch (InvalidArgumentException $exception) {
            abort(400, $exception->getMessage());
        }

        session()->forget(['cart', 'checkout_cart', 'checkout_cart_expires_at']);

        $allowed = session('guest_allowed_order_ids', []);
        $allowed[] = $order->id;

        session([
            'guest_allowed_order_ids' => array_values(array_unique($allowed)),
            'checkout_last_order_id' => $order->id,
            'checkout_customer' => [
                'full_name' => $customerName,
                'phone' => $customerPhone,
                'email' => $request->user()?->email,
                'fulfillment_mode' => $fulfillmentMode,
            ],
        ]);

        return redirect()->route('payment.checkout', $order);
    }

    private function recoverPendingOrderFromSession(Request $request, TenantContext $tenantContext): ?Order
    {
        $lastOrderId = (int) $request->session()->get('checkout_last_order_id', 0);

        if ($lastOrderId <= 0) {
            return null;
        }

        $order = Order::query()
            ->whereKey($lastOrderId)
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->whereNull('user_id')
            ->where('status', 'pending')
            ->whereIn('payment_status', ['pending', 'in_process'])
            ->first();

        if (! $order) {
            return null;
        }

        $allowedOrderIds = $request->session()->get('guest_allowed_order_ids', []);

        if (! in_array($order->id, $allowedOrderIds, true)) {
            return null;
        }

        return $order;
    }

    private function resolveCheckoutCart(): ?array
    {
        $cart = $this->cartService->getCart();

        if (! empty($cart['items'])) {
            session([
                'checkout_cart' => $cart,
                'checkout_cart_expires_at' => now()->addMinutes(5)->toIso8601String(),
            ]);

            return $cart;
        }

        return $this->getCheckoutFallbackCart();
    }

    private function findPreferredAddressByCustomer(TenantContext $tenantContext, string $phoneDigits, string $fullName): ?Address
    {
        $inputTokens = $this->nameTokens($fullName);

        if ($inputTokens === []) {
            return null;
        }

        return Address::query()
            ->preferredByCustomer(
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
                $phoneDigits
            )
            ->latest('updated_at')
            ->get()
            ->first(function (Address $address) use ($inputTokens): bool {
                $storedTokens = $this->nameTokens((string) $address->full_name);

                return array_intersect($inputTokens, $storedTokens) !== [];
            });
    }

    private function findPreferredAddressByPhone(TenantContext $tenantContext, string $phoneDigits): ?Address
    {
        return Address::query()
            ->preferredByPhone(
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
                $phoneDigits
            )
            ->latest('updated_at')
            ->first();
    }

    private function hasSearchableNameFragment(string $fullName): bool
    {
        return $this->nameTokens($fullName) !== [];
    }

    private function normalizeName(string $value): string
    {
        $normalized = mb_strtolower(trim($value));
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;

        return $normalized;
    }

    private function nameTokens(string $value): array
    {
        $normalized = $this->normalizeName($value);
        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $normalized) ?: $normalized;

        $parts = preg_split('/[^a-z0-9]+/i', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $ignored = ['da', 'das', 'de', 'des', 'di', 'do', 'dos', 'e'];

        return array_values(array_unique(array_filter($parts, function (string $part) use ($ignored): bool {
            return strlen($part) >= 3 && ! in_array($part, $ignored, true);
        })));
    }

    private function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    private function getCheckoutFallbackCart(): ?array
    {
        $cart = session('checkout_cart');
        $expiresAt = session('checkout_cart_expires_at');

        if (! is_array($cart) || empty($cart['items']) || ! is_string($expiresAt) || trim($expiresAt) === '') {
            return null;
        }

        if (now()->greaterThan(now()->parse($expiresAt))) {
            session()->forget(['checkout_cart', 'checkout_cart_expires_at']);

            return null;
        }

        session(['checkout_cart_expires_at' => now()->addMinutes(5)->toIso8601String()]);

        return $cart;
    }
}
