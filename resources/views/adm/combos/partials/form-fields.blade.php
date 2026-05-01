@php
    $existingProductItems = collect($combo?->items ?? [])
        ->where('item_type', 'product')
        ->keyBy('product_id');

    $existingBeverageItems = collect($combo?->items ?? [])
        ->where('item_type', 'beverage')
        ->keyBy('beverage_id');

    $oldProductIds   = collect(old('product_ids', $existingProductItems->keys()->map(fn($id) => (string) $id)->all()));
    $oldProductQtys  = old('product_qtys', $existingProductItems->mapWithKeys(fn($item) => [(string) $item->product_id => $item->quantity])->all());
    $oldBeverageIds  = collect(old('beverage_ids', $existingBeverageItems->keys()->map(fn($id) => (string) $id)->all()));
    $oldBeverageQtys = old('beverage_qtys', $existingBeverageItems->mapWithKeys(fn($item) => [(string) $item->beverage_id => $item->quantity])->all());
@endphp

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div>
        <x-input-label value="Nome do combo" />
        <x-text-input name="name" class="mt-1 block w-full" :value="old('name', $combo?->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label value="Descricao (gerada automaticamente)" />
        <input
            type="hidden"
            name="description"
            data-combo-description-input
            value="{{ old('description', $combo?->description) }}"
        >
        <div
            class="mt-1 block w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 min-h-[2.5rem]"
            data-combo-description-display
        >{{ old('description', $combo?->description) ?: 'Selecione produtos e bebidas abaixo' }}</div>
    </div>

    <div>
        <x-input-label value="Ordem" />
        <x-text-input name="sort_order" type="number" min="0" class="mt-1 block w-full" :value="old('sort_order', $combo?->sort_order ?? 0)" />
    </div>

    <div>
        <x-input-label value="Preco do combo (R$)" />
        <x-text-input
            name="combo_price"
            type="number"
            step="0.01"
            min="0"
            class="mt-1 block w-full"
            :value="old('combo_price', $combo?->combo_price)"
            required
        />
        <x-input-error :messages="$errors->get('combo_price')" class="mt-2" />
    </div>

    <div>
        <x-input-label value="Preco de referencia (R$)" />
        <x-text-input
            type="text"
            class="mt-1 block w-full"
            value="{{ old('combo_compare_price', $combo?->combo_compare_price ? number_format($combo->combo_compare_price, 2, ',', '.') : '') }}"
            readonly
            disabled
            data-combo-compare-price
        />
        <p class="mt-1 text-xs text-gray-500">Calculado automaticamente pela soma dos itens × quantidade.</p>
    </div>

    <div>
        <x-input-label value="Inicio (opcional)" />
        <x-text-input name="starts_at" type="datetime-local" class="mt-1 block w-full" :value="old('starts_at', optional($combo?->starts_at)->format('Y-m-d\TH:i'))" />
    </div>

    <div>
        <x-input-label value="Fim (opcional)" />
        <x-text-input name="ends_at" type="datetime-local" class="mt-1 block w-full" :value="old('ends_at', optional($combo?->ends_at)->format('Y-m-d\TH:i'))" />
    </div>

    <div class="lg:col-span-2 flex items-center gap-2 rounded-lg border border-gray-200 p-3">
        <input type="hidden" name="active" value="0">
        <input type="checkbox" name="active" value="1" id="active_{{ $combo?->id ?? 'new' }}" class="rounded border-gray-300" @checked(old('active', $combo?->active ?? true))>
        <label for="active_{{ $combo?->id ?? 'new' }}" class="text-sm text-gray-700 cursor-pointer">Ativo na vitrine</label>
    </div>
</div>

<div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
    {{-- Card produtos --}}
    <div>
        <h3 class="font-semibold text-gray-800">Produtos no combo</h3>
        <p class="text-xs text-gray-500 mb-2">Marque e informe a quantidade de cada produto.</p>
        <x-input-error :messages="$errors->get('product_ids')" class="mb-2" />
        <div class="max-h-96 overflow-auto rounded-lg border p-2 space-y-2">
            @forelse($products as $p)
                @php
                    $checked = $oldProductIds->contains((string) $p->id);
                    $qty = (int) ($oldProductQtys[(string) $p->id] ?? 1);
                @endphp
                <label class="flex items-center gap-2 rounded border border-gray-200 p-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="product_ids[]"
                        value="{{ $p->id }}"
                        class="border-gray-300 shrink-0"
                        data-combo-product
                        data-price="{{ number_format((float) $p->price, 2, '.', '') }}"
                        data-id="{{ $p->id }}"
                        data-name="{{ $p->name }}"
                        @checked($checked)
                    >
                    <img src="{{ $p->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border shrink-0">
                    <span class="text-sm text-gray-700 flex-1 min-w-0 truncate">{{ $p->name }} — R$ {{ number_format($p->price, 2, ',', '.') }}</span>
                    <input
                        type="number"
                        name="product_qtys[{{ $p->id }}]"
                        value="{{ $qty }}"
                        min="1"
                        max="99"
                        class="w-16 rounded-md border-gray-300 text-sm text-center shrink-0 {{ $checked ? '' : 'hidden' }}"
                        data-combo-qty="{{ $p->id }}"
                    >
                </label>
            @empty
                <p class="text-sm text-gray-500 p-2">Nenhum produto ativo.</p>
            @endforelse
        </div>
    </div>

    {{-- Card bebidas --}}
    <div>
        <h3 class="font-semibold text-gray-800">Bebidas no combo</h3>
        <p class="text-xs text-gray-500 mb-2">Marque e informe a quantidade de cada bebida.</p>
        <x-input-error :messages="$errors->get('beverage_ids')" class="mb-2" />
        <div class="max-h-96 overflow-auto rounded-lg border p-2 space-y-2">
            @forelse($beverages as $b)
                @php
                    $checked = $oldBeverageIds->contains((string) $b->id);
                    $qty = (int) ($oldBeverageQtys[(string) $b->id] ?? 1);
                @endphp
                <label class="flex items-center gap-2 rounded border border-gray-200 p-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="beverage_ids[]"
                        value="{{ $b->id }}"
                        class="border-gray-300 shrink-0"
                        data-combo-beverage
                        data-price="{{ number_format((float) $b->price, 2, '.', '') }}"
                        data-id="{{ $b->id }}"
                        data-name="{{ trim($b->brand . ' ' . $b->name) }}"
                        @checked($checked)
                    >
                    <img src="{{ $b->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border shrink-0">
                    <span class="text-sm text-gray-700 flex-1 min-w-0 truncate">{{ trim($b->brand . ' ' . $b->name) }} — R$ {{ number_format($b->price, 2, ',', '.') }}</span>
                    <input
                        type="number"
                        name="beverage_qtys[{{ $b->id }}]"
                        value="{{ $qty }}"
                        min="1"
                        max="99"
                        class="w-16 rounded-md border-gray-300 text-sm text-center shrink-0 {{ $checked ? '' : 'hidden' }}"
                        data-combo-qty="{{ $b->id }}"
                    >
                </label>
            @empty
                <p class="text-sm text-gray-500 p-2">Nenhuma bebida ativa.</p>
            @endforelse
        </div>
    </div>
</div>


<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="lg:col-span-2">
        <x-input-label value="Nome do combo" />
        <x-text-input name="name" class="mt-1 block w-full" :value="old('name', $combo?->name)" required />
    </div>

    <div>
        <x-input-label value="Descricao" />
        <x-text-input name="description" class="mt-1 block w-full" :value="old('description', $combo?->description)" />
    </div>

    <div>
        <x-input-label value="Ordem" />
        <x-text-input name="sort_order" type="number" min="0" class="mt-1 block w-full" :value="old('sort_order', $combo?->sort_order ?? 0)" />
    </div>

    <div>
        <x-input-label value="Inicio (opcional)" />
        <x-text-input name="starts_at" type="datetime-local" class="mt-1 block w-full" :value="old('starts_at', optional($combo?->starts_at)->format('Y-m-d\TH:i'))" />
    </div>

    <div>
        <x-input-label value="Fim (opcional)" />
        <x-text-input name="ends_at" type="datetime-local" class="mt-1 block w-full" :value="old('ends_at', optional($combo?->ends_at)->format('Y-m-d\TH:i'))" />
    </div>

    <div>
        <x-input-label value="Preco do combo (R$)" />
        <x-text-input
            name="combo_price"
            type="number"
            step="0.01"
            min="0"
            class="mt-1 block w-full"
            :value="old('combo_price', $combo?->combo_price)"
            required
        />
        <x-input-error :messages="$errors->get('combo_price')" class="mt-2" />
    </div>

    <div>
        <x-input-label value="Preco de referencia (R$)" />
        <x-text-input
            type="text"
            class="mt-1 block w-full"
            value=""
            readonly
            disabled
            data-combo-compare-price
        />
        <p class="mt-2 text-xs text-gray-500">Calculado automaticamente pela soma dos itens selecionados.</p>
    </div>

    <div class="lg:col-span-2 flex items-center gap-2 rounded-lg border border-gray-200 p-3">
        <input type="hidden" name="active" value="0">
        <input type="checkbox" name="active" value="1" id="active_{{ $combo?->id ?? 'new' }}" class="rounded border-gray-300" @checked(old('active', $combo?->active ?? true))>
        <label for="active_{{ $combo?->id ?? 'new' }}" class="text-sm text-gray-700 cursor-pointer">Ativo na vitrine</label>
    </div>
</div>

<div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
    {{-- Card produtos --}}
    <div>
        <h3 class="font-semibold text-gray-800">Produtos no combo</h3>
        <p class="text-xs text-gray-500 mb-2">Selecione um ou mais produtos e informe a quantidade.</p>
        <x-input-error :messages="$errors->get('product_ids')" class="mb-2" />
        <div class="max-h-96 overflow-auto rounded-lg border p-2 space-y-2">
            @forelse($products as $p)
                @php
                    $checked = $oldProductIds->contains((string) $p->id);
                    $qty = (int) ($oldProductQtys[(string) $p->id] ?? 1);
                @endphp
                <label class="flex items-center gap-2 rounded border border-gray-200 p-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="product_ids[]"
                        value="{{ $p->id }}"
                        class="border-gray-300"
                        data-combo-product
                        data-price="{{ number_format((float) $p->price, 2, '.', '') }}"
                        data-id="{{ $p->id }}"
                        @checked($checked)
                    >
                    <img src="{{ $p->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border shrink-0">
                    <span class="text-sm text-gray-700 flex-1">{{ $p->name }} — R$ {{ number_format($p->price, 2, ',', '.') }}</span>
                    <input
                        type="number"
                        name="product_qtys[{{ $p->id }}]"
                        value="{{ $qty }}"
                        min="1"
                        max="99"
                        class="w-16 rounded-md border-gray-300 text-sm text-center {{ $checked ? '' : 'hidden' }}"
                        data-combo-qty="{{ $p->id }}"
                    >
                </label>
            @empty
                <p class="text-sm text-gray-500 p-2">Nenhum produto ativo para selecionar.</p>
            @endforelse
        </div>
    </div>

    {{-- Card bebidas --}}
    <div>
        <h3 class="font-semibold text-gray-800">Bebidas no combo</h3>
        <p class="text-xs text-gray-500 mb-2">Selecione uma ou mais bebidas e informe a quantidade.</p>
        <x-input-error :messages="$errors->get('beverage_ids')" class="mb-2" />
        <div class="max-h-96 overflow-auto rounded-lg border p-2 space-y-2">
            @forelse($beverages as $b)
                @php
                    $checked = $oldBeverageIds->contains((string) $b->id);
                    $qty = (int) ($oldBeverageQtys[(string) $b->id] ?? 1);
                @endphp
                <label class="flex items-center gap-2 rounded border border-gray-200 p-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="beverage_ids[]"
                        value="{{ $b->id }}"
                        class="border-gray-300"
                        data-combo-beverage
                        data-price="{{ number_format((float) $b->price, 2, '.', '') }}"
                        data-id="{{ $b->id }}"
                        @checked($checked)
                    >
                    <img src="{{ $b->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border shrink-0">
                    <span class="text-sm text-gray-700 flex-1">{{ trim($b->brand . ' ' . $b->name) }} — R$ {{ number_format($b->price, 2, ',', '.') }}</span>
                    <input
                        type="number"
                        name="beverage_qtys[{{ $b->id }}]"
                        value="{{ $qty }}"
                        min="1"
                        max="99"
                        class="w-16 rounded-md border-gray-300 text-sm text-center {{ $checked ? '' : 'hidden' }}"
                        data-combo-qty="{{ $b->id }}"
                    >
                </label>
            @empty
                <p class="text-sm text-gray-500 p-2">Nenhuma bebida ativa para selecionar.</p>
            @endforelse
        </div>
    </div>
</div>
