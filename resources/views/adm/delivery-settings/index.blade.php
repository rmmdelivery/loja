<x-app-layout>
    <x-slot name="header">
        <span class="text-sm font-semibold text-slate-800">Configurações</span>
    </x-slot>

    <x-settings-nav />

    <div class="py-2 bg-gray-50 min-h-screen" data-delivery-settings-page>
        <div class="mx-auto max-w-2xl px-3 space-y-2 text-xs">

            {{-- ALERTAS --}}
            @if (session('success'))
                <div class="flex items-center gap-2 border border-green-200 bg-green-50 px-3 py-1.5 text-green-800 rounded">
                    <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="border border-red-200 bg-red-50 px-3 py-1.5 text-red-800 rounded">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- LAYOUT RESPONSIVO: mobile (endereço > horário > nova faixa > faixas) | desktop (esquerda + direita) --}}
            <div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_20rem] gap-2 items-start">

                {{-- ENDEREÇO --}}
                <section class="border border-gray-200 rounded-lg bg-white shadow-sm overflow-hidden md:col-start-1">
                        <div class="flex justify-between items-center px-3 py-2 border-b border-gray-100 bg-gray-50">
                            <span class="font-semibold text-gray-700 text-[11px] tracking-wide uppercase">Endereço da loja</span>
                            @if ($storeAddress)
                                <span class="text-[9px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold">✓ Configurado</span>
                            @else
                                <span class="text-[9px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-semibold">Pendente</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('adm.entrega.store-address.upsert') }}" class="p-2" data-store-address-form>
                            @csrf
                            <div class="space-y-1">
                                {{-- Linha 1: CEP --}}
                                <div class="grid grid-cols-12 gap-1">
                                    <div class="col-span-12">
                                        <input name="cep" required placeholder="CEP"
                                            value="{{ old('cep', $storeAddress?->cep) }}"
                                            class="w-full h-6 border border-gray-300 rounded px-2 text-[11px] focus:outline-none focus:border-orange-400 focus:ring-1 focus:ring-orange-400"
                                            inputmode="numeric" data-cep-input>
                                    </div>
                                </div>
                                {{-- Linha 2: Logradouro --}}
                                <div class="grid grid-cols-12 gap-1">
                                    <div class="col-span-12">
                                        <input name="logradouro" required placeholder="Logradouro"
                                            value="{{ old('logradouro', $storeAddress?->logradouro) }}"
                                            class="w-full h-6 border border-gray-300 rounded px-2 text-[11px] focus:outline-none focus:border-orange-400 focus:ring-1 focus:ring-orange-400"
                                            data-address-street>
                                    </div>
                                </div>
                                {{-- Linha 3: Número + UF --}}
                                <div class="grid grid-cols-12 gap-1">
                                    <div class="col-span-8">
                                        <input name="numero" required placeholder="Nº"
                                            value="{{ old('numero', $storeAddress?->numero) }}"
                                            class="w-full h-6 border border-gray-300 rounded px-2 text-[11px] focus:outline-none focus:border-orange-400 focus:ring-1 focus:ring-orange-400"
                                            inputmode="numeric">
                                    </div>
                                    <div class="col-span-4">
                                        <input name="estado" placeholder="UF"
                                            value="{{ old('estado', $storeAddress?->estado) }}"
                                            class="w-full h-6 border border-gray-300 rounded px-2 text-[11px] focus:outline-none focus:border-orange-400 focus:ring-1 focus:ring-orange-400"
                                            data-address-state>
                                    </div>
                                </div>
                                {{-- Linha 4: Bairro --}}
                                <div class="grid grid-cols-12 gap-1">
                                    <div class="col-span-12">
                                        <input name="bairro" required placeholder="Bairro"
                                            value="{{ old('bairro', $storeAddress?->bairro) }}"
                                            class="w-full h-6 border border-gray-300 rounded px-2 text-[11px] focus:outline-none focus:border-orange-400 focus:ring-1 focus:ring-orange-400"
                                            data-address-neighborhood>
                                    </div>
                                </div>

                                {{-- Linha 5: Cidade --}}
                                <div class="grid grid-cols-12 gap-1">
                                    <div class="col-span-12">
                                        <input name="cidade" required placeholder="Cidade"
                                            value="{{ old('cidade', $storeAddress?->cidade) }}"
                                            class="w-full h-6 border border-gray-300 rounded px-2 text-[11px] focus:outline-none focus:border-orange-400 focus:ring-1 focus:ring-orange-400"
                                            data-address-city>
                                    </div>
                                </div>

                                {{-- Linha 6: Botao separado --}}
                                <div class="grid grid-cols-12 gap-1">
                                    <div class="col-span-12 flex items-center">
                                        <button type="submit" class="w-full h-6 bg-green-600 hover:bg-green-700 text-white text-[10px] font-semibold rounded transition-colors">
                                            Salvar
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @if ($storeAddress)
                                <p class="text-[9px] text-gray-400 mt-1">
                                    {{ number_format($storeAddress->latitude, 5, ',', '.') }}, {{ number_format($storeAddress->longitude, 5, ',', '.') }}
                                </p>
                            @endif
                        </form>
                </section>

                {{-- HORÁRIO (direita no desktop) --}}
                <section class="w-full md:w-80 md:col-start-2 md:row-start-1 md:row-span-3 border border-gray-200 rounded-lg bg-white shadow-sm overflow-hidden self-start">
                    <div class="px-3 py-2 border-b border-gray-100 bg-gray-50">
                        <span class="font-semibold text-gray-700 text-[11px] tracking-wide uppercase">Atendimento</span>
                    </div>

                    @php
                        $dayLabels = [
                            'segunda' => 'Segunda',
                            'terca'   => 'Terça',
                            'quarta'  => 'Quarta',
                            'quinta'  => 'Quinta',
                            'sexta'   => 'Sexta',
                            'sabado'  => 'Sábado',
                            'domingo' => 'Domingo',
                        ];
                    @endphp

                    <style>
                        .day-row:has(input[type=checkbox]:checked) { background-color: #bbf7d0; }
                        .day-row:not(:has(input[type=checkbox]:checked)) .day-label { color: #9ca3af; }
                    </style>

                    <form method="POST" action="{{ route('adm.entrega.service-hours.update') }}" class="p-2">
                        @csrf
                        <div class="space-y-0.5">
                            @foreach ($dayLabels as $dayKey => $dayLabel)
                                <div class="day-row grid grid-cols-12 gap-1 items-center py-0.5 rounded px-1 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                                    <div class="col-span-2 text-xs font-medium text-gray-600 day-label">{{ $dayLabel }}</div>
                                    <div class="col-span-1 flex justify-center">
                                        <input type="hidden" name="service_hours[{{ $dayKey }}][enabled]" value="0">
                                        <input type="checkbox"
                                            name="service_hours[{{ $dayKey }}][enabled]"
                                            value="1"
                                            class="h-3 w-3 rounded border-gray-300 text-orange-500 focus:ring-orange-400"
                                            @checked((bool) old("service_hours.$dayKey.enabled", data_get($serviceHours, "$dayKey.enabled", false)))>
                                    </div>
                                    <div class="col-span-4">
                                        <input type="time"
                                            name="service_hours[{{ $dayKey }}][start]"
                                            value="{{ old("service_hours.$dayKey.start", data_get($serviceHours, "$dayKey.start", '18:00')) }}"
                                            class="w-full h-5 border border-gray-300 rounded px-0.5 text-[9px] focus:outline-none focus:border-orange-400" required>
                                    </div>
                                    <div class="col-span-4">
                                        <input type="time"
                                            name="service_hours[{{ $dayKey }}][end]"
                                            value="{{ old("service_hours.$dayKey.end", data_get($serviceHours, "$dayKey.end", '23:00')) }}"
                                            class="w-full h-5 border border-gray-300 rounded px-0.5 text-[9px] focus:outline-none focus:border-orange-400" required>
                                    </div>
                                    <div class="col-span-1"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-2 flex justify-end">
                            <button type="submit" class="h-6 px-3 bg-green-600 hover:bg-green-700 text-white text-[10px] font-semibold rounded transition-colors">
                                Salvar
                            </button>
                        </div>
                    </form>
                </section>

                {{-- NOVA FAIXA --}}
                <section class="border border-gray-200 rounded-lg bg-white shadow-sm overflow-hidden md:col-start-1">
                    <div class="px-3 py-2 border-b border-gray-100 bg-gray-50">
                        <span class="font-semibold text-gray-700 text-[11px] tracking-wide uppercase">Nova faixa</span>
                    </div>
                    <form method="POST" action="{{ route('adm.entrega.zones.store') }}" class="p-2 space-y-1">
                        @csrf
                        <div class="grid grid-cols-2 gap-1">
                            <input name="raio_km" type="number" step="0.1" min="0.1" required
                                placeholder="Raio (km)"
                                class="h-6 border border-gray-300 rounded px-2 text-[11px] focus:outline-none focus:border-orange-400 focus:ring-1 focus:ring-orange-400">
                            <input name="valor" type="number" step="0.01" min="0" required
                                placeholder="Valor (R$)"
                                class="h-6 border border-gray-300 rounded px-2 text-[11px] focus:outline-none focus:border-orange-400 focus:ring-1 focus:ring-orange-400">
                        </div>
                        <button type="submit" class="w-full h-6 bg-green-600 hover:bg-green-700 text-white text-[10px] font-semibold rounded transition-colors">
                            + Adicionar
                        </button>
                    </form>
                </section>

                {{-- LISTA DE FAIXAS --}}
                <section class="border border-gray-200 rounded-lg bg-white shadow-sm overflow-hidden md:col-start-1">
                    <div class="px-3 py-2 border-b border-gray-100 bg-gray-50">
                        <span class="font-semibold text-gray-700 text-[11px] tracking-wide uppercase">Faixas configuradas</span>
                    </div>
                    <div class="p-2 space-y-1">
                        @forelse ($zones->sortBy('raio_km') as $zone)
                            <div class="flex justify-between items-center rounded px-2 py-1 bg-gray-50 border border-gray-100">
                                <span class="text-[10px] text-gray-700">
                                    <span class="font-semibold text-gray-900">{{ number_format($zone->raio_km, 1, ',', '') }} km</span>
                                    <span class="text-gray-400 mx-1">→</span>
                                    <span class="font-semibold text-emerald-700">R$ {{ number_format($zone->valor, 2, ',', '.') }}</span>
                                </span>
                                <form method="POST" action="{{ route('adm.entrega.zones.destroy', $zone) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[9px] text-red-400 hover:text-red-600 font-semibold px-1 transition-colors">
                                        excluir
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="text-[10px] text-gray-400 text-center py-3">
                                Nenhuma faixa configurada
                            </div>
                        @endforelse
                    </div>
                </section>

            </div>

        </div>
    </div>
</x-app-layout>
