<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">Promocao do dia</h2>
                <h6 class="mt-0.5 text-[10px] sm:text-xs text-gray-500">resources\views\adm\promocoes\edit.blade.php</h6>
            </div>

            <div class="w-full sm:w-auto">
                <a href="{{ route('adm.produtos.index') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                    Voltar ao catalogo
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $selectedProductId = (int) old('product_id', $selectedProductId ?? 0);
        $selectedBeverageId = (int) old('beverage_id', $selectedBeverageId ?? 0);
        $selectedProduct = collect($products ?? [])->firstWhere('id', $selectedProductId);
        $selectedBeverage = collect($beverages ?? [])->firstWhere('id', $selectedBeverageId);
        $referencePrice = number_format(
            (float) ($selectedProduct->price ?? 0) + (float) ($selectedBeverage->price ?? 0),
            2,
            ',',
            '.'
        );
    @endphp

    <div class="py-4" data-daily-promotion-page>
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 text-red-800 px-4 py-3 border border-red-200">
                    <ul class="list-disc ms-5 space-y-0.5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <form method="POST" action="{{ route('adm.promocoes.update') }}" class="p-4 sm:p-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="lg:col-span-2">
                            <x-input-label value="Titulo da promocao" />
                            <x-text-input
                                name="title"
                                type="text"
                                class="mt-1 block w-full"
                                required
                                :value="old('title', $promotion->title)"
                            />
                        </div>

                        <div class="lg:col-span-2">
                            <x-input-label value="Descricao" />
                            <textarea name="description" rows="2" class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0">{{ old('description', $promotion->description) }}</textarea>
                        </div>

                        <div>
                            <x-input-label value="Preco do combo (R$)" />
                            <x-text-input
                                name="combo_price"
                                type="number"
                                min="0"
                                step="0.01"
                                class="mt-1 block w-full"
                                :value="old('combo_price', $promotion->combo_price)"
                            />
                            <x-input-error :messages="$errors->get('combo_price')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label value="Preco de referencia (R$)" />
                            <x-text-input
                                type="text"
                                class="mt-1 block w-full"
                                :value="$referencePrice"
                                readonly
                                disabled
                                data-promotion-compare-price
                            />
                            <p class="mt-2 text-xs text-gray-500">Calculado automaticamente pela soma do produto e da bebida selecionados.</p>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="inline-flex items-center gap-2">
                                <input type="hidden" name="active" value="0">
                                <input type="checkbox" name="active" value="1" class="rounded border-gray-300" @checked(old('active', $promotion->active))>
                                <span class="text-sm text-gray-700">Ativar promocao na vitrine hoje</span>
                            </label>
                        </div>

                        <div>
                            <h3 class="font-semibold text-gray-800">Produto em promocao</h3>
                            <p class="text-xs text-gray-500 mb-2">Selecione exatamente um produto.</p>
                            <x-input-error :messages="$errors->get('product_id')" class="mb-2" />
                            <div class="max-h-96 overflow-auto rounded-lg border p-2 space-y-2">
                                @forelse($products as $p)
                                    <label class="flex items-center gap-2 rounded border border-gray-200 p-2">
                                        <input
                                            type="radio"
                                            name="product_id"
                                            value="{{ $p->id }}"
                                            class="border-gray-300"
                                            data-promotion-product
                                            data-price="{{ number_format((float) $p->price, 2, '.', '') }}"
                                            @checked($selectedProductId === (int) $p->id)
                                        >
                                        <img src="{{ $p->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border">
                                        <span class="text-sm text-gray-700">{{ $p->name }} - R$ {{ number_format($p->price, 2, ',', '.') }}</span>
                                    </label>
                                @empty
                                    <p class="text-sm text-gray-500 p-2">Nenhum produto ativo para selecionar.</p>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <h3 class="font-semibold text-gray-800">Bebida em promocao</h3>
                            <p class="text-xs text-gray-500 mb-2">Selecione exatamente uma bebida.</p>
                            <x-input-error :messages="$errors->get('beverage_id')" class="mb-2" />
                            <div class="max-h-96 overflow-auto rounded-lg border p-2 space-y-2">
                                @forelse($beverages as $b)
                                    <label class="flex items-center gap-2 rounded border border-gray-200 p-2">
                                        <input
                                            type="radio"
                                            name="beverage_id"
                                            value="{{ $b->id }}"
                                            class="border-gray-300"
                                            data-promotion-beverage
                                            data-price="{{ number_format((float) $b->price, 2, '.', '') }}"
                                            @checked($selectedBeverageId === (int) $b->id)
                                        >
                                        <img src="{{ $b->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border">
                                        <span class="text-sm text-gray-700">{{ $b->brand }} {{ $b->name }} - R$ {{ number_format($b->price, 2, ',', '.') }}</span>
                                    </label>
                                @empty
                                    <p class="text-sm text-gray-500 p-2">Nenhuma bebida ativa para selecionar.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex gap-2">
                        <x-primary-button>Salvar promocao</x-primary-button>
                        <a href="{{ route('adm.produtos.index') }}"
                           class="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
