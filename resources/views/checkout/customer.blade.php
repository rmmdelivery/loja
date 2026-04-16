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
                                class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500"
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
                                class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500"
                                placeholder="(11) 99999-9999"
                                required
                            >
                        </div>

                        <button type="submit" class="inline-flex items-center justify-center rounded-md bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 sm:mb-px">
                            Consultar cadastro
                        </button>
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
                                <a href="{{ route('checkout.customer.create', ['full_name' => $fullName ?? '', 'phone' => $phone, 'address_action' => 'register']) }}#cadastro-endereco" class="inline-flex items-center rounded-md bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600">
                                    Cadastrar endereço
                                </a>
                            </div>
                        </div>
                    @endif

                    @if($activeAddressState === 'matched')
                        <form class="mt-6 space-y-5" method="POST" action="{{ route('checkout.customer.store') }}">
                            @csrf
                            <input type="hidden" name="full_name" value="{{ old('full_name', $fullName ?? '') }}">
                            <input type="hidden" name="phone" value="{{ old('phone', $phone) }}">
                            <input type="hidden" name="address_action" value="{{ old('address_action', $addressAction ?? '') }}">

                            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                                <h4 class="text-sm font-semibold text-emerald-900">Encontramos seu cadastro 🙂</h4>
                                <p class="mt-1 text-xs text-emerald-800">Confira seu endereço antes de continuar:</p>

                                <div class="mt-3 rounded-md border border-emerald-200 bg-white px-3 py-3 text-sm text-gray-700">
                                    <strong>{{ $matchedAddress->logradouro }}, {{ $matchedAddress->numero }}</strong>
                                    @if($matchedAddress->complemento)
                                        - {{ $matchedAddress->complemento }}
                                    @endif
                                    <div class="mt-1 text-xs text-gray-600">
                                        {{ $matchedAddress->bairro }} - {{ $matchedAddress->cidade }}/{{ strtoupper($matchedAddress->estado) }} - CEP {{ $matchedAddress->cep }}
                                    </div>
                                </div>

                                <label class="mt-3 inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                                    <input type="checkbox" name="confirm_existing" value="1" @checked(old('confirm_existing')) class="rounded border-gray-300 text-orange-500 focus:ring-orange-500">
                                    Confirmo que quero usar meu cadastro para esta entrega
                                </label>

                                <div class="mt-3">
                                    <a href="{{ route('checkout.customer.create', ['full_name' => $fullName ?? '', 'phone' => $phone, 'address_action' => 'edit']) }}#cadastro-endereco" class="inline-flex items-center rounded-md border border-orange-200 bg-white px-4 py-2 text-sm font-semibold text-orange-600 shadow-sm transition hover:bg-orange-50">
                                        Editar endereço
                                    </a>
                                </div>
                            </div>

                            <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                                <a href="{{ route('cart.index') }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    Voltar ao carrinho
                                </a>
                                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-orange-500 px-5 py-2 text-sm font-semibold text-white hover:bg-orange-600">
                                    Confirmar destino e pagar com Pix
                                </button>
                            </div>
                        </form>
                    @endif

                    @if(in_array($activeAddressState, ['register', 'edit'], true))
                        <form id="cadastro-endereco" class="mt-6 space-y-5 rounded-lg border border-gray-200 p-4" method="POST" action="{{ route('checkout.customer.store') }}" data-checkout-address-form>
                            @csrf
                            <input type="hidden" name="full_name" value="{{ old('full_name', $fullName ?? '') }}">
                            <input type="hidden" name="phone" value="{{ old('phone', $phone) }}">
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
                                    <input name="cep" type="text" value="{{ old('cep', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->cep : '') }}" placeholder="00000-000" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" data-cep-input>
                                    <p class="mt-1 text-xs text-gray-500 hidden" data-cep-status></p>
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-sm font-medium text-gray-700">Logradouro</label>
                                    <input name="logradouro" type="text" value="{{ old('logradouro', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->logradouro : '') }}" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" data-address-street>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Número <span class="text-red-500">*</span></label>
                                    <input name="numero" type="text" value="{{ old('numero', (($addressAction ?? '') === 'edit' && $matchedAddress) ? $matchedAddress->numero : '') }}" class="mt-1 block w-full rounded-md border border-gray-400 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500">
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
                            <span>Total</span>
                            <strong>R$ {{ number_format((float) ($cart['subtotal'] ?? 0), 2, ',', '.') }}</strong>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
