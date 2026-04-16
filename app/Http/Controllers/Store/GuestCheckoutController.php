<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class GuestCheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly CartService $cartService
    ) {
    }

    public function create(Request $request): View
    {
        $tenantContext = app(TenantContext::class);

        $phone = (string) $request->query('phone', session('checkout_customer.phone', ''));
        $phoneDigits = $this->onlyDigits($phone);

        $preferredAddresses = collect();

        if (strlen($phoneDigits) >= 10) {
            $preferredAddresses = Address::query()
                ->preferredByPhone(
                    $tenantContext->organizationId(),
                    $tenantContext->unitId(),
                    $phoneDigits
                )
                ->latest('updated_at')
                ->get();
        }

        $cart = $this->cartService->getCart();

        if (! empty($cart['items'])) {
            session([
                'checkout_cart' => $cart,
                'checkout_cart_expires_at' => now()->addMinutes(5)->toIso8601String(),
            ]);
        } else {
            session()->forget(['checkout_cart', 'checkout_cart_expires_at']);
        }

        return view('checkout.customer', [
            'cart' => $cart,
            'phone' => $phone,
            'preferredAddresses' => $preferredAddresses,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantContext = app(TenantContext::class);

        $cart = $this->cartService->getCart();
        if (empty($cart['items'])) {
            $cart = $this->getCheckoutFallbackCart();
        }

        if (! is_array($cart) || empty($cart['items'])) {
            return redirect()->route('cart.index')->with('error', 'Seu carrinho expirou. Adicione o item novamente para continuar.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'existing_address_id' => ['nullable', 'integer'],
            'confirm_existing' => ['nullable', 'boolean'],
            'logradouro' => ['nullable', 'string', 'max:255'],
            'numero' => ['nullable', 'string', 'max:50'],
            'complemento' => ['nullable', 'string', 'max:255'],
            'bairro' => ['nullable', 'string', 'max:120'],
            'cidade' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'string', 'size:2'],
            'cep' => ['nullable', 'string', 'max:9'],
            'is_alternative' => ['nullable', 'boolean'],
        ]);

        $phoneDigits = $this->onlyDigits($validated['phone']);
        if (! in_array(strlen($phoneDigits), [10, 11], true)) {
            return back()->withErrors([
                'phone' => 'Informe o celular com DDD válido.',
            ])->withInput();
        }

        $isAlternative = (bool) ($validated['is_alternative'] ?? false);
        $cepDigits = $this->onlyDigits((string) ($validated['cep'] ?? ''));
        if ($cepDigits !== '' && strlen($cepDigits) !== 8) {
            return back()->withErrors([
                'cep' => 'Informe um CEP válido (00000-000).',
            ])->withInput();
        }

        $existingAddressId = $validated['existing_address_id'] ?? null;
        $hasAnyNewAddressField = collect(['logradouro', 'numero', 'bairro', 'cidade', 'estado', 'cep'])
            ->contains(fn (string $field): bool => ! empty($validated[$field]));

        $hasCompleteNewAddress = collect(['logradouro', 'numero', 'bairro', 'cidade', 'estado', 'cep'])
            ->every(fn (string $field): bool => ! empty($validated[$field]));

        if ($hasAnyNewAddressField && ! $hasCompleteNewAddress) {
            return back()->withErrors([
                'logradouro' => 'Preencha todos os campos do novo endereço para continuar.',
            ])->withInput();
        }

        if (! $hasAnyNewAddressField && $existingAddressId && ! $request->boolean('confirm_existing')) {
            return back()->withErrors([
                'confirm_existing' => 'Confirme o endereço selecionado para continuar.',
            ])->withInput();
        }

        $address = DB::transaction(function () use ($validated, $phoneDigits, $isAlternative, $existingAddressId, $request, $hasCompleteNewAddress, $tenantContext) {
            // Se o cliente preencheu novo destino completo, ele tem prioridade
            // sobre qualquer endereço previamente selecionado na lista.
            if ($hasCompleteNewAddress) {
                if (! $isAlternative) {
                    Address::query()
                        ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                        ->where('phone_digits', $phoneDigits)
                        ->update(['is_preferred' => false]);
                }

                return Address::create([
                    'user_id' => $request->user()?->id,
                    'organization_id' => $tenantContext->organizationId(),
                    'unit_id' => $tenantContext->unitId(),
                    'full_name' => $validated['full_name'],
                    'phone' => $validated['phone'],
                    'phone_digits' => $phoneDigits,
                    'is_preferred' => ! $isAlternative,
                    'is_alternative' => $isAlternative,
                    'logradouro' => $validated['logradouro'],
                    'numero' => $validated['numero'],
                    'complemento' => $validated['complemento'] ?? null,
                    'bairro' => $validated['bairro'],
                    'cidade' => $validated['cidade'],
                    'estado' => strtoupper((string) $validated['estado']),
                    'cep' => preg_replace('/(\d{5})(\d{3})/', '$1-$2', $this->onlyDigits((string) $validated['cep'])),
                ]);
            }

            if ($existingAddressId) {
                if (! $request->boolean('confirm_existing')) {
                    return null;
                }

                return Address::query()
                    ->preferredByPhone(
                        $tenantContext->organizationId(),
                        $tenantContext->unitId(),
                        $phoneDigits
                    )
                    ->whereKey((int) $existingAddressId)
                    ->first();
            }

            foreach (['logradouro', 'numero', 'bairro', 'cidade', 'estado', 'cep'] as $field) {
                if (empty($validated[$field])) {
                    return null;
                }
            }

            if (! $isAlternative) {
                Address::query()
                    ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                    ->where('phone_digits', $phoneDigits)
                    ->update(['is_preferred' => false]);
            }

            return Address::create([
                'user_id' => $request->user()?->id,
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'phone_digits' => $phoneDigits,
                'is_preferred' => ! $isAlternative,
                'is_alternative' => $isAlternative,
                'logradouro' => $validated['logradouro'],
                'numero' => $validated['numero'],
                'complemento' => $validated['complemento'] ?? null,
                'bairro' => $validated['bairro'],
                'cidade' => $validated['cidade'],
                'estado' => strtoupper((string) $validated['estado']),
                'cep' => preg_replace('/(\d{5})(\d{3})/', '$1-$2', $this->onlyDigits((string) $validated['cep'])),
            ]);
        });

        if (! $address) {
            if (! $hasAnyNewAddressField && ! $existingAddressId) {
                return back()->withErrors([
                    'logradouro' => 'Informe um novo endereço ou selecione um endereço encontrado para continuar.',
                ])->withInput();
            }

            return back()->withErrors([
                'logradouro' => 'Confirme um endereço existente ou preencha um novo destino completo.',
            ])->withInput();
        }

        try {
            $order = $this->checkoutService->createOrderFromCart(
                $tenantContext,
                $request->user(),
                $cart,
                [
                    'name' => $validated['full_name'],
                    'email' => $validated['email'] ?? $request->user()?->email,
                    'phone' => $validated['phone'],
                    'delivery_address_id' => $address->id,
                    'delivery_snapshot' => [
                        'full_name' => $address->full_name,
                        'phone' => $address->phone,
                        'logradouro' => $address->logradouro,
                        'numero' => $address->numero,
                        'complemento' => $address->complemento,
                        'bairro' => $address->bairro,
                        'cidade' => $address->cidade,
                        'estado' => $address->estado,
                        'cep' => $address->cep,
                    ],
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
            'checkout_customer' => [
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
            ],
        ]);

        return redirect()->route('pix.show', $order);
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
