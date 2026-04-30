<div class="grid grid-cols-1 md:grid-cols-12 gap-2 rounded-md border border-gray-200 p-2" data-item-row>
    <div class="md:col-span-2">
        <x-input-label value="Tipo" />
        <select name="items[{{ $index }}][item_type]" class="mt-1 block w-full rounded-md border-gray-300 text-sm" data-item-type>
            <option value="product" @selected(($item['item_type'] ?? 'product') === 'product')>Produto</option>
            <option value="beverage" @selected(($item['item_type'] ?? '') === 'beverage')>Bebida</option>
        </select>
    </div>

    <div class="md:col-span-4" data-item-product-wrap>
        <x-input-label value="Produto" />
        <select name="items[{{ $index }}][product_id]" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
            <option value="">Selecione</option>
            @foreach($products as $product)
                <option value="{{ $product->id }}" @selected((int) ($item['product_id'] ?? 0) === (int) $product->id)>
                    {{ $product->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="md:col-span-4 hidden" data-item-beverage-wrap>
        <x-input-label value="Bebida" />
        <select name="items[{{ $index }}][beverage_id]" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
            <option value="">Selecione</option>
            @foreach($beverages as $beverage)
                <option value="{{ $beverage->id }}" @selected((int) ($item['beverage_id'] ?? 0) === (int) $beverage->id)>
                    {{ trim($beverage->brand . ' ' . $beverage->name) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="md:col-span-2" data-item-slug-wrap>
        <x-input-label value="Tamanho" />
        <select name="items[{{ $index }}][product_price_slug]" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
            <option value="">Padrao</option>
            @foreach($availableProductPriceOptions as $priceOption)
                <option value="{{ $priceOption['slug'] }}" @selected((string) ($item['product_price_slug'] ?? '') === (string) $priceOption['slug'])>
                    {{ $priceOption['name'] ?: $priceOption['slug'] }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="md:col-span-1">
        <x-input-label value="Qtd" />
        <x-text-input name="items[{{ $index }}][quantity]" type="number" min="1" max="99" class="mt-1 block w-full" :value="(int) ($item['quantity'] ?? 1)" />
    </div>

    <div class="md:col-span-1">
        <x-input-label value="Ordem" />
        <x-text-input name="items[{{ $index }}][sort_order]" type="number" min="0" max="9999" class="mt-1 block w-full" :value="(int) ($item['sort_order'] ?? 0)" />
    </div>

    <div class="md:col-span-12 flex justify-end">
        <button type="button" class="rounded-md border border-red-200 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-50" data-remove-item-row>
            Remover item
        </button>
    </div>
</div>
