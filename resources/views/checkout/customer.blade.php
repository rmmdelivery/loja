<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Confirmação de Entrega
        </h2>
    </x-slot>

    <div class="py-6">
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
                    <p class="mt-1 text-sm text-gray-500">Não precisa criar conta. Informe apenas os dados para este pedido.</p>

                    <form class="mt-5 space-y-5" method="GET" action="{{ route('checkout.customer.create') }}">
                        <div>
                            <label for="lookup_phone" class="block text-sm font-medium text-gray-700">Celular com DDD</label>
                            <input
                                id="lookup_phone"
                                name="phone"
                                type="text"
                                value="{{ old('phone', $phone) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500"
                                placeholder="(11) 99999-9999"
                            >
                            <p class="mt-1 text-xs text-gray-400">Buscamos apenas endereço preferencial para agilizar.</p>
                        </div>
                        <button type="submit" class="inline-flex items-center rounded-md border border-pink-200 bg-pink-50 px-4 py-2 text-sm font-medium text-pink-700 hover:bg-pink-100">
                            Consultar cadastro
                        </button>
                    </form>

                    <form class="mt-6 space-y-5" method="POST" action="{{ route('checkout.customer.store') }}">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="full_name" class="block text-sm font-medium text-gray-700">Nome completo</label>
                                <input id="full_name" name="full_name" type="text" value="{{ old('full_name', session('checkout_customer.full_name')) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500" required>
                            </div>
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700">Celular com DDD</label>
                                <input id="phone" name="phone" type="text" value="{{ old('phone', $phone ?: session('checkout_customer.phone')) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500" required>
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">E-mail (opcional)</label>
                                <input id="email" name="email" type="email" value="{{ old('email', session('checkout_customer.email')) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                            </div>
                        </div>

                        @if($preferredAddresses->isNotEmpty())
                            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                                <h4 class="text-sm font-semibold text-emerald-900">Encontramos endereços preferenciais para este celular</h4>
                                <p class="mt-1 text-xs text-emerald-800">Escolha um e confirme, ou informe outro destino abaixo.</p>

                                <div class="mt-3 space-y-2">
                                    @foreach($preferredAddresses as $addr)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-md border border-emerald-200 bg-white px-3 py-2">
                                            <input type="radio" name="existing_address_id" value="{{ $addr->id }}" @checked(old('existing_address_id') == $addr->id)>
                                            <span class="text-sm text-gray-700">
                                                <strong>{{ $addr->logradouro }}, {{ $addr->numero }}</strong>
                                                @if($addr->complemento) - {{ $addr->complemento }} @endif
                                                - {{ $addr->bairro }} - {{ $addr->cidade }}/{{ strtoupper($addr->estado) }} - CEP {{ $addr->cep }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>

                                <label class="mt-3 inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="confirm_existing" value="1" @checked(old('confirm_existing'))>
                                    Confirmo este endereço para entrega
                                </label>
                            </div>
                        @endif

                        <div class="rounded-lg border border-gray-200 p-4">
                            <h4 class="text-sm font-semibold text-gray-900">Novo destino (caso queira alterar local)</h4>
                            <p class="mt-1 text-xs text-gray-500">Se preencher um novo destino, ele substitui a escolha acima neste pedido.</p>

                            <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-6">
                                <div class="sm:col-span-4">
                                    <label class="block text-sm font-medium text-gray-700">Logradouro</label>
                                    <input name="logradouro" type="text" value="{{ old('logradouro') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Número</label>
                                    <input name="numero" type="text" value="{{ old('numero') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-sm font-medium text-gray-700">Complemento</label>
                                    <input name="complemento" type="text" value="{{ old('complemento') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-sm font-medium text-gray-700">Bairro</label>
                                    <input name="bairro" type="text" value="{{ old('bairro') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-sm font-medium text-gray-700">Cidade</label>
                                    <input name="cidade" type="text" value="{{ old('cidade') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                                </div>
                                <div class="sm:col-span-1">
                                    <label class="block text-sm font-medium text-gray-700">UF</label>
                                    <input name="estado" type="text" maxlength="2" value="{{ old('estado') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">CEP</label>
                                    <input name="cep" type="text" value="{{ old('cep') }}" placeholder="00000-000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500">
                                </div>
                            </div>

                            <label class="mt-3 inline-flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="is_alternative" value="1" @checked(old('is_alternative'))>
                                Endereço alternativo (não salvar para busca rápida futura)
                            </label>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                            <a href="{{ route('cart.index') }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                Voltar ao carrinho
                            </a>
                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-pink-600 px-5 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                                Confirmar destino e pagar com Pix
                            </button>
                        </div>
                    </form>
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
