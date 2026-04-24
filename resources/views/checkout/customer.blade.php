<x-app-layout>
    <div class="py-6" data-checkout-customer-page>
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <section class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-4 sm:p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-gray-900">Seus dados para entrega</h3>

                    @php
                        $hasAddressFormErrors = $errors->has('logradouro') || $errors->has('numero') || $errors->has('bairro') || $errors->has('cidade') || $errors->has('estado') || $errors->has('cep');
                        $activeAddressState = null;
                        $isPickup = ($fulfillmentMode ?? 'delivery') === 'pickup';
                        $deliveryAvailable = (bool) data_get($deliveryQuote ?? [], 'available', false);
                        $deliveryFee = (float) data_get($deliveryQuote ?? [], 'fee', 0);
                        $deliveryDistance = data_get($deliveryQuote ?? [], 'distance_km');
                        $deliveryRadius = data_get($deliveryQuote ?? [], 'zone_radius_km');
                        $cartSubtotal = (float) ($cart['subtotal'] ?? 0);
                        $cartTotal = $cartSubtotal + ($isPickup ? 0 : ($deliveryAvailable ? $deliveryFee : 0));

                        if (($showAddressForm ?? false) || $hasAddressFormErrors) {
                            $activeAddressState = (($addressAction ?? '') === 'edit') ? 'edit' : 'register';
                        } elseif (($lookupError ?? null) !== null) {
                            $activeAddressState = 'lookup-error';
                        } elseif (($lookupAttempted ?? false) && ! $matchedAddress) {
                            $activeAddressState = 'not-found';
                        } elseif ($matchedAddress) {
                            $activeAddressState = 'matched';
                        }
                    @endphp

                    @if($activeAddressState === 'matched')
                        <div class="mt-5 rounded-lg border border-gray-200 bg-gray-50 p-4 sm:hidden">
                            <div>
                                <span class="block text-xs font-medium uppercase tracking-wide text-gray-500">Nome</span>
                                <span class="mt-1 block text-sm font-semibold text-gray-900">{{ $fullName }}</span>
                            </div>
                            <div class="mt-3">
                                <span class="block text-xs font-medium uppercase tracking-wide text-gray-500">Celular</span>
                                <span class="mt-1 block text-sm font-semibold text-gray-900">{{ $phone }}</span>
                            </div>
                        </div>
                    @endif

                    <form class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end {{ $activeAddressState === 'matched' ? 'hidden sm:grid' : '' }}" method="GET" action="{{ route('checkout.customer.create') }}">
                        <div>
                            <label for="lookup_full_name" class="block text-sm font-medium text-gray-700">Nome completo</label>
                            <input
                                id="lookup_full_name"
                                name="full_name"
                                type="text"
                                value="{{ old('full_name', $fullName ?? '') }}"
                                class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500 {{ $activeAddressState === 'matched' ? 'bg-gray-100' : '' }}"
                                @if($activeAddressState === 'matched') style="background-color: rgb(243 244 246);" @endif
                                @readonly($activeAddressState === 'matched')
                                required
                            >
                        </div>

                        <div>
                            <label for="lookup_phone" class="block text-sm font-medium text-gray-700">Celular com DDD</label>
                            <input
                                id="lookup_phone"
                                name="phone"
                                type="text"
                                value="{{ old('phone', $phone) }}"
                                class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500 {{ $activeAddressState === 'matched' ? 'bg-gray-100' : '' }}"
                                placeholder="(11) 99999-9999"
                                inputmode="tel"
                                autocomplete="tel"
                                @if($activeAddressState === 'matched') style="background-color: rgb(243 244 246);" @endif
                                @readonly($activeAddressState === 'matched')
                                required
                            >
                        </div>

                        @if($activeAddressState !== 'matched')
                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 sm:mb-px">
                                Pesquisar
                            </button>
                        @endif

                        <input type="hidden" name="fulfillment_mode" value="delivery">
                    </form>

                    @if($activeAddressState === 'lookup-error')
                        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            {{ $lookupError }}
                        </div>
                    @elseif($activeAddressState === 'not-found')
                        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            <p>Não encontramos seu endereço.</p>
                            <p>Você pode cadastrar agora 🙂</p>

                            <div class="mt-3">
                                <a href="{{ route('checkout.customer.create', ['full_name' => $fullName ?? '', 'phone' => $phone, 'fulfillment_mode' => 'delivery', 'address_action' => 'register']) }}#cadastro-endereco" class="inline-flex items-center rounded-md bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600">
                                    Cadastrar endereço
                                </a>
                            </div>
                        </div>
                    @endif

                    @if($activeAddressState === 'matched')
                        <form class="mt-6 space-y-5" method="POST" action="{{ route('checkout.customer.store') }}" data-fulfillment-form data-cart-subtotal="{{ number_format($cartSubtotal, 2, '.', '') }}" data-delivery-fee="{{ number_format($deliveryFee, 2, '.', '') }}">
                            @csrf
                            <input type="hidden" name="full_name" value="{{ old('full_name', $fullName ?? '') }}">
                            <input type="hidden" name="phone" value="{{ old('phone', $phone) }}">
                            <input type="hidden" name="address_action" value="{{ old('address_action', $addressAction ?? '') }}">

                            <div>
                                <span class="block text-sm font-medium text-gray-700">Como voce quer receber?</span>
                                <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                                    <label class="inline-flex items-center gap-2 rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                        <input type="radio" name="fulfillment_mode" value="delivery" @checked(($fulfillmentMode ?? 'delivery') === 'delivery') class="border-gray-300 text-orange-500 focus:ring-orange-500">
                                        Entrega
                                    </label>
                                    <label class="inline-flex items-center gap-2 rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700">
                                        <input type="radio" name="fulfillment_mode" value="pickup" @checked(($fulfillmentMode ?? 'delivery') === 'pickup') class="border-gray-300 text-orange-500 focus:ring-orange-500">
                                        Retirar no balcao
                                    </label>
                                </div>
                            </div>

                            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4" data-matched-card>
                                <h4 class="text-sm font-semibold text-emerald-900">Encontramos seu cadastro 🙂</h4>
                                <p class="mt-1 text-xs text-emerald-800">
                                    @if($isPickup)
                                        Seu cadastro foi localizado. Selecione retirada no balcao para continuar sem taxa.
                                    @endif
                                </p>

                                <div class="mt-3 rounded-md border border-emerald-200 bg-white px-3 py-3 text-sm text-gray-700 {{ $isPickup ? 'hidden' : '' }}" data-address-box>
                                    <strong>{{ $matchedAddress->logradouro }}, {{ $matchedAddress->numero }}</strong>
                                    @if($matchedAddress->complemento)
                                        - {{ $matchedAddress->complemento }}
                                    @endif
                                    <div class="mt-1 text-xs text-gray-600">
                                        {{ $matchedAddress->bairro }} - {{ $matchedAddress->cidade }}/{{ strtoupper($matchedAddress->estado) }} - CEP {{ $matchedAddress->cep }}
                                    </div>
                                </div>

                                @if($isPickup)
                                    <div class="mt-3 rounded-md border border-blue-200 bg-white px-3 py-3 text-sm text-blue-800" data-pickup-message>
                                        Retirada no balcao selecionada. Nenhuma taxa de entrega sera cobrada.
                                    </div>
                                @elseif($deliveryQuote)
                                    @if($deliveryAvailable)
                                        <div class="mt-3 rounded-md border border-emerald-200 bg-white px-3 py-3 text-sm text-emerald-900" data-delivery-available-box>
                                            <div class="font-semibold">Entrega disponivel para este endereco.</div>
                                            <div class="mt-1 text-xs text-emerald-800">
                                                Distancia aproximada: {{ number_format((float) $deliveryDistance, 2, ',', '.') }} km
                                                • Faixa aplicada: ate {{ number_format((float) $deliveryRadius, 2, ',', '.') }} km
                                                • Taxa: R$ {{ number_format($deliveryFee, 2, ',', '.') }}
                                            </div>
                                        </div>
                                    @else
                                        <div class="mt-3 rounded-md border border-red-200 bg-white px-3 py-3 text-sm text-red-700" data-delivery-unavailable-box>
                                            <div class="font-semibold">Nao entregamos nesse endereco no momento.</div>
                                            <div class="mt-1 text-xs">
                                                {{ data_get($deliveryQuote, 'reason') }}
                                                @if($deliveryDistance !== null)
                                                    Distancia aproximada: {{ number_format((float) $deliveryDistance, 2, ',', '.') }} km.
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @endif

                                @if(! $isPickup && $deliveryAvailable)
                                    <label class="mt-3 inline-flex items-center gap-2 text-sm font-medium text-gray-700" data-confirm-existing>
                                        <input type="checkbox" name="confirm_existing" value="1" @checked(old('confirm_existing')) class="rounded border-gray-300 text-orange-500 focus:ring-orange-500">
                                        Confirmo que quero usar meu cadastro para esta entrega
                                    </label>
                                @endif

                                <div class="mt-3 {{ $isPickup ? 'hidden' : '' }}" data-edit-address-action>
                                    <a href="{{ route('checkout.customer.create', ['full_name' => $fullName ?? '', 'phone' => $phone, 'fulfillment_mode' => 'delivery', 'address_action' => 'edit']) }}#cadastro-endereco" class="inline-flex items-center rounded-md border border-orange-200 bg-white px-4 py-2 text-sm font-semibold text-orange-600 shadow-sm transition hover:bg-orange-50">
                                        Editar endereço
                                    </a>
                                </div>
                            </div>

                            @if($isPickup || $deliveryAvailable)
                                <div class="flex flex-col gap-2 sm:flex-row sm:justify-end" data-submit-actions>
                                    <a href="{{ route('cart.index') }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                        Voltar ao carrinho
                                    </a>
                                    <button type="submit" class="inline-flex items-center justify-center rounded-md bg-orange-500 px-5 py-2 text-sm font-semibold text-white hover:bg-orange-600" data-submit-button>
                                        {{ $isPickup ? 'Confirmar retirada e pagar com Pix' : 'Confirmar destino e pagar com Pix' }}
                                    </button>
                                </div>
                            @endif
                        </form>
                    @endif

                    @if(in_array($activeAddressState, ['register', 'edit'], true))
                        <form id="cadastro-endereco" class="mt-6 space-y-5 rounded-lg border border-gray-200 p-4" method="POST" action="{{ route('checkout.customer.store') }}" data-checkout-address-form>
                            @csrf
                            <input type="hidden" name="full_name" value="{{ old('full_name', $fullName ?? '') }}">
                            <input type="hidden" name="phone" value="{{ old('phone', $phone) }}">
                            <input type="hidden" name="fulfillment_mode" value="delivery">
                            <input type="hidden" name="address_action" value="{{ old('address_action', $addressAction ?? 'register') }}">
                            <input type="hidden" name="estado" value="{{ old('estado', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->estado : '') }}" data-address-state>

                            <div>
                                <h4 class="text-sm font-semibold text-gray-900">
                                    {{ ($addressAction ?? '') === 'edit' ? 'Editar endereço' : 'Cadastrar endereço' }}
                                </h4>
                                <p class="mt-1 text-xs text-gray-500">Digite o CEP para preencher logradouro, bairro e cidade automaticamente.</p>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-6">
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">CEP</label>
                                    <input name="cep" type="text" value="{{ old('cep', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->cep : '') }}" placeholder="00000-000" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" inputmode="numeric" autocomplete="postal-code" data-cep-input>
                                    <p class="mt-1 text-xs text-gray-500 hidden" data-cep-status></p>
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-sm font-medium text-gray-700">Logradouro</label>
                                    <input name="logradouro" type="text" value="{{ old('logradouro', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->logradouro : '') }}" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" data-address-street>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Número <span class="text-red-500">*</span></label>
                                    <input name="numero" type="text" value="{{ old('numero', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->numero : '') }}" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" inputmode="numeric" autocomplete="off">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-sm font-medium text-gray-700">Complemento</label>
                                    <input name="complemento" type="text" value="{{ old('complemento', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->complemento : '') }}" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-sm font-medium text-gray-700">Bairro</label>
                                    <input name="bairro" type="text" value="{{ old('bairro', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->bairro : '') }}" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" data-address-neighborhood>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-sm font-medium text-gray-700">Cidade</label>
                                    <input name="cidade" type="text" value="{{ old('cidade', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->cidade : '') }}" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" data-address-city>
                                </div>
                            </div>

                            <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-orange-500 px-5 py-2 text-sm font-semibold text-white hover:bg-orange-600">
                                    Salvar endereço e continuar
                                </button>
                            </div>
                        </form>
                    @endif
                </section>

                <aside class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm h-fit">
                    <h3 class="text-base font-semibold text-gray-900">Resumo do pedido</h3>
                    <div class="mt-3 space-y-2 text-sm text-gray-600">
                        <div class="flex justify-between">
                            <span>Itens</span>
                            <strong>{{ $cart['count'] ?? 0 }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Subtotal</span>
                            <strong>R$ {{ number_format($cartSubtotal, 2, ',', '.') }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span data-summary-mode-label>{{ $isPickup ? 'Retirada' : 'Entrega' }}</span>
                            @if($isPickup)
                                <strong class="text-emerald-600" data-summary-mode-value>Sem taxa</strong>
                            @elseif($deliveryQuote)
                                @if($deliveryAvailable)
                                    <strong data-summary-mode-value>R$ {{ number_format($deliveryFee, 2, ',', '.') }}</strong>
                                @else
                                    <strong class="text-red-600" data-summary-mode-value>Indisponivel</strong>
                                @endif
                            @else
                                <strong class="text-gray-500" data-summary-mode-value>A calcular</strong>
                            @endif
                        </div>
                        <div class="flex justify-between border-t border-gray-100 pt-2 text-gray-900">
                            <span>Total</span>
                            <strong data-summary-total>R$ {{ number_format($cartTotal, 2, ',', '.') }}</strong>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
