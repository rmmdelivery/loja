<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Entrega por raio</h2>
                <p class="text-sm text-gray-500">Cadastre o endereço da loja e configure os valores por distância.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-6" data-delivery-settings-page>
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
                <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Endereço da loja</h3>
                            <p class="mt-1 text-sm text-gray-500">Esse endereço será a origem usada para calcular distância do motoboy.</p>
                        </div>
                        @if ($storeAddress)
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Configurado</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">Pendente</span>
                        @endif
                    </div>

                    <form class="mt-5 space-y-5" method="POST" action="{{ route('adm.entrega.store-address.upsert') }}" data-store-address-form>
                        @csrf

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-6">
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">CEP</label>
                                <input name="cep" type="text" value="{{ old('cep', $storeAddress?->cep) }}" placeholder="00000-000" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" inputmode="numeric" autocomplete="postal-code" data-cep-input required>
                                <p class="mt-1 hidden text-xs text-gray-500" data-cep-status></p>
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-sm font-medium text-gray-700">Logradouro</label>
                                <input name="logradouro" type="text" value="{{ old('logradouro', $storeAddress?->logradouro) }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" data-address-street required>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Número</label>
                                <input name="numero" type="text" value="{{ old('numero', $storeAddress?->numero) }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" inputmode="numeric" autocomplete="off" required>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Bairro</label>
                                <input name="bairro" type="text" value="{{ old('bairro', $storeAddress?->bairro) }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" data-address-neighborhood required>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Cidade</label>
                                <input name="cidade" type="text" value="{{ old('cidade', $storeAddress?->cidade) }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" data-address-city required>
                            </div>
                        </div>

                        <input type="hidden" name="estado" value="{{ old('estado') }}" data-address-state>

                        @if ($storeAddress)
                            <div class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
                                Coordenadas atuais: {{ number_format((float) $storeAddress->latitude, 6, ',', '.') }}, {{ number_format((float) $storeAddress->longitude, 6, ',', '.') }}
                            </div>
                        @endif

                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">
                                Salvar endereço da loja
                            </button>
                        </div>
                    </form>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">Nova faixa de entrega</h3>
                    <p class="mt-1 text-sm text-gray-500">Cadastre o menor raio que cubra a distância e o valor que será cobrado.</p>

                    <form class="mt-5 space-y-4" method="POST" action="{{ route('adm.entrega.zones.store') }}">
                        @csrf

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Raio máximo (km)</label>
                            <input name="raio_km" type="number" min="0.1" step="0.1" value="{{ old('raio_km') }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Valor da entrega</label>
                            <input name="valor" type="number" min="0" step="0.01" value="{{ old('valor') }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Ordem</label>
                            <input name="ordem" type="number" min="1" step="1" value="{{ old('ordem', ($zones->max('ordem') ?? 0) + 1) }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" required>
                        </div>

                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="ativo" value="1" checked>
                            Faixa ativa
                        </label>

                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">
                                Adicionar faixa
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Faixas configuradas</h3>
                        <p class="mt-1 text-sm text-gray-500">A menor faixa que cobrir a distância será usada no cálculo da entrega.</p>
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    @forelse ($zones as $zone)
                        <form class="grid gap-4 rounded-xl border border-gray-200 p-4 lg:grid-cols-[1fr_1fr_0.8fr_auto_auto] lg:items-end" method="POST" action="{{ route('adm.entrega.zones.update', $zone) }}">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Raio máximo (km)</label>
                                <input name="raio_km" type="number" min="0.1" step="0.1" value="{{ old('raio_km.' . $zone->id, number_format((float) $zone->raio_km, 2, '.', '')) }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valor</label>
                                <input name="valor" type="number" min="0" step="0.01" value="{{ old('valor.' . $zone->id, number_format((float) $zone->valor, 2, '.', '')) }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Ordem</label>
                                <input name="ordem" type="number" min="1" step="1" value="{{ old('ordem.' . $zone->id, $zone->ordem) }}" class="mt-1 block w-full rounded-md border border-gray-300 bg-white shadow-sm focus:border-orange-500 focus:ring-orange-500" required>
                            </div>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 lg:mb-2">
                                <input type="checkbox" name="ativo" value="1" @checked($zone->ativo)>
                                Ativa
                            </label>
                            <div class="flex gap-2">
                                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-orange-500 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-600">
                                    Salvar
                                </button>
                                <button form="delete-zone-{{ $zone->id }}" type="submit" class="inline-flex items-center justify-center rounded-md border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">
                                    Excluir
                                </button>
                            </div>
                        </form>

                        <form id="delete-zone-{{ $zone->id }}" method="POST" action="{{ route('adm.entrega.zones.destroy', $zone) }}" class="hidden">
                            @csrf
                            @method('DELETE')
                        </form>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-8 text-center text-sm text-gray-500">
                            Nenhuma faixa de entrega configurada ainda.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
