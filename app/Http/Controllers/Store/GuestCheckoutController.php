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

        $fullName = trim((string) $request->query('full_name', session('checkout_customer.full_name', '')));
        $phone = (string) $request->query('phone', session('checkout_customer.phone', ''));
        $addressAction = (string) $request->query('address_action', '');
        $phoneDigits = $this->onlyDigits($phone);
        $lookupAttempted = $request->hasAny(['full_name', 'phone']);
        $matchedAddress = null;
        $lookupError = null;

        if ($lookupAttempted && ! $this->hasSearchableNameFragment($fullName)) {
            $lookupError = 'Informe nome ou sobrenome valido para localizar o cadastro.';
        } elseif ($fullName !== '' && in_array(strlen($phoneDigits), [10, 11], true)) {
            $matchedAddress = $this->findPreferredAddressByCustomer($tenantContext, $phoneDigits, $fullName);
        }

        $cart = $this->resolveCheckoutCart();

        if (! is_array($cart) || empty($cart['items'])) {
            $cart = ['items' => [], 'count' => 0, 'subtotal' => 0];
        }

        return view('checkout.customer', [
            'cart' => $cart,
            'fullName' => $fullName,
            'phone' => $phone,
            'addressAction' => $addressAction,
            'showAddressForm' => in_array($addressAction, ['register', 'edit'], true),
            'lookupAttempted' => $lookupAttempted,
            'lookupError' => $lookupError,
            'matchedAddress' => $matchedAddress,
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

        if (! in_array(strlen($phoneDigits), [10, 11], true)) {
            return back()->withErrors([
                'phone' => 'Informe o celular com DDD válido.',
            ])->withInput();
        }

        $address = $this->findPreferredAddressByCustomer($tenantContext, $phoneDigits, $validated['full_name']);
        $addressByPhone = $this->findPreferredAddressByPhone($tenantContext, $phoneDigits);
        $addressState = strtoupper((string) ($validated['estado'] ?? $address?->estado ?? ''));

        $addressAction = (string) ($validated['address_action'] ?? '');
        $hasAnyAddressField = collect(['cep', 'logradouro', 'numero', 'bairro', 'cidade', 'estado'])
            ->contains(fn (string $field): bool => ! empty($validated[$field]));

        if (in_array($addressAction, ['register', 'edit'], true) || $hasAnyAddressField) {
            if ($addressByPhone && ! $address) {
                return back()->withErrors([
                    'phone' => 'Ja existe um endereco cadastrado para este telefone.',
                ])->withInput();
            }

            $hasCompleteAddress = collect(['cep', 'logradouro', 'numero', 'bairro', 'cidade', 'estado'])
                ->every(fn (string $field): bool => ! empty($validated[$field]));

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

            $address = DB::transaction(function () use ($request, $tenantContext, $validated, $address, $phoneDigits, $addressState) {
                $resolvedState = strtoupper((string) ($addressState ?: ''));

                if ($address) {
                    $address->fill([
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
                    $address->save();

                    return $address;
                }

                if ($resolvedState === '') {
                    return null;
                }

                Address::query()
                    ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                    ->where('phone_digits', $phoneDigits)
                    ->update(['is_preferred' => false]);

                return Address::create([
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
        }

        if (! $address) {
            return back()->withErrors([
                'phone' => 'Nome e telefone nao conferem com um cadastro salvo.',
                'cep' => 'Nao foi possivel salvar sem uma UF ja existente para este cadastro.',
            ])->withInput();
        }

        if (! in_array($addressAction, ['register', 'edit'], true) && ! $request->boolean('confirm_existing')) {
            return back()->withErrors([
                'confirm_existing' => 'Confirme que quer usar este cadastro para continuar.',
            ])->withInput();
        }

        return $this->finalizeOrder($request, $tenantContext, $cart, $address);
    }

    private function finalizeOrder(Request $request, TenantContext $tenantContext, array $cart, Address $address): RedirectResponse
    {
        try {
            $order = $this->checkoutService->createOrderFromCart(
                $tenantContext,
                $request->user(),
                $cart,
                [
                    'name' => $address->full_name,
                    'email' => $request->user()?->email,
                    'phone' => $address->phone,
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
                'full_name' => $address->full_name,
                'phone' => $address->phone,
                'email' => $request->user()?->email,
            ],
        ]);

        return redirect()->route('pix.show', $order);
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
