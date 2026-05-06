<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <h2 class="truncate text-sm font-semibold text-slate-800">Promocao do dia</h2>
                <h6 class="mt-0.5 text-[10px] sm:text-xs text-gray-500">resources\views\adm\promocoes\edit.blade.php</h6>
            </div>

            <div class="w-full sm:w-auto">
                <a href="{{ route('adm.produtos.index') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center inline-flex h-8 items-center justify-center rounded border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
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
        $selectedProductPriceSlug = (string) old('product_price_slug', $selectedProductPriceSlug ?? '');
        $selectedProductPriceOptions = collect($selectedProduct?->sizes ?? [])->map(static fn ($size) => [
            'slug' => (string) $size->slug,
            'name' => (string) $size->name,
            'price' => (float) $size->price,
        ])->values();
        $selectedProductPrice = $selectedProductPriceOptions->firstWhere('slug', $selectedProductPriceSlug);
        $selectedReferenceProductPrice = (float) ($selectedProductPrice['price'] ?? $selectedProductPriceOptions->max('price') ?? 0);
        $referencePrice = number_format(
            $selectedReferenceProductPrice + (float) ($selectedBeverage->price ?? 0),
            2,
            ',',
            '.'
        );
    @endphp

    <div class="py-2" data-daily-promotion-page>
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-4 lg:px-5">
            @if (session('success'))
                <div class="mb-2 rounded border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-2 rounded border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800">
                    <ul class="list-disc ms-5 space-y-0.5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <form method="POST" action="{{ route('adm.promocoes.update') }}" class="p-3">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="lg:col-span-2">
                            <x-input-label value="Titulo da promocao" />
                            <select name="title" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-gray-400 focus:ring-0">
                                <option value="" disabled @selected(!old('title', $promotion->title))>Selecione o periodo</option>
                                <option value="Promoção do Dia" @selected(old('title', $promotion->title) === 'Promoção do Dia')>Promoção do Dia</option>
                                <option value="Promoção da Semana" @selected(old('title', $promotion->title) === 'Promoção da Semana')>Promoção da Semana</option>
                                <option value="Promoção do Mês" @selected(old('title', $promotion->title) === 'Promoção do Mês')>Promoção do Mês</option>
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <x-input-label value="Descricao" />
                            <input type="hidden" name="description" data-promotion-title value="{{ old('description', $promotion->description) }}">
                            <div class="mt-1 block w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 min-h-[2.5rem]" data-promotion-title-display>
                                {{ old('description', $promotion->description) ?: 'Selecione um produto e uma bebida' }}
                            </div>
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

                        <div class="lg:col-span-2 flex flex-col gap-3 rounded-lg border border-gray-200 p-3 md:flex-row md:items-end md:justify-between">
                            <label class="inline-flex items-center gap-2">
                                <input type="hidden" name="active" value="0">
                                <input type="checkbox" name="active" value="1" class="rounded border-gray-300" @checked(old('active', $promotion->active))>
                                <span class="text-sm text-gray-700">Ativar promocao na vitrine hoje</span>
                            </label>

                            <x-primary-button type="submit">Salvar promocao</x-primary-button>

                            <div class="w-full md:max-w-xs">
                                <x-input-label for="product_price_slug" value="Tamanho do produto" />
                                <select
                                    id="product_price_slug"
                                    name="product_price_slug"
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm focus:border-gray-400 focus:ring-0"
                                    data-product-price-slug
                                >
                                    <option value="" disabled @selected(!$selectedProductPriceSlug)>Selecione o tamanho</option>
                                    @foreach($availableProductPriceOptions as $priceOption)
                                        <option value="{{ $priceOption['slug'] }}" @selected($selectedProductPriceSlug === $priceOption['slug'])>
                                            {{ $priceOption['name'] ?: $priceOption['slug'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('product_price_slug')" class="mt-2" />
                            </div>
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
                                            data-base-price="{{ number_format((float) $p->display_price, 2, '.', '') }}"
                                            data-price="{{ number_format((float) $p->display_price, 2, '.', '') }}"
                                                    data-product-name="{{ $p->name }}"
                                            data-price-options='@json($p->sizes->map(static fn ($size) => ["slug" => (string) $size->slug, "name" => (string) $size->name, "price" => (float) $size->price])->values())'
                                            @checked($selectedProductId === (int) $p->id)
                                        >
                                        <img src="{{ $p->cover_url }}" alt="" class="h-8 w-8 rounded object-cover border">
                                        <span class="text-sm text-gray-700" data-product-price-label>
                                            {{ $p->name }} - R$ {{ number_format($p->display_price, 2, ',', '.') }}
                                        </span>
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
                                            data-beverage-name="{{ $b->name }}"
                                            data-volume-ml="{{ $b->volume_ml }}"
                                            @checked($selectedBeverageId === (int) $b->id)
                                        >
                                        <img src="{{ $b->cover_url }}" alt="" class="h-8 w-8 rounded object-cover border">
                                        <span class="text-sm text-gray-700">{{ $b->brand }} {{ $b->name }} - R$ {{ number_format($b->price, 2, ',', '.') }}</span>
                                    </label>
                                @empty
                                    <p class="text-sm text-gray-500 p-2">Nenhuma bebida ativa para selecionar.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 flex gap-2">
                        <a href="{{ route('adm.produtos.index') }}"
                           class="inline-flex items-center justify-center inline-flex h-8 items-center justify-center rounded border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const priceField = document.querySelector('[data-promotion-compare-price]');
            const productInputs = Array.from(document.querySelectorAll('[data-promotion-product]'));
            const beverageInputs = Array.from(document.querySelectorAll('[data-promotion-beverage]'));
            const slugSelect = document.querySelector('[data-product-price-slug]');

            if (!priceField || !slugSelect || productInputs.length === 0) {
                return;
            }

            const formatCurrency = (value) => Number(value || 0).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });

            const titleInput = document.querySelector('[data-promotion-title]');
            const titleDisplay = document.querySelector('[data-promotion-title-display]');

            const getSelectedProduct = () => productInputs.find((input) => input.checked) ?? null;
            const getSelectedBeverage = () => beverageInputs.find((input) => input.checked) ?? null;
            const getSelectedBeveragePrice = () => {
                const beverage = getSelectedBeverage();
                return beverage ? Number(beverage.dataset.price || 0) : 0;
            };

            const updateTitle = () => {
                const product = getSelectedProduct();
                const productName = product?.dataset.productName || '';
                const beverage = getSelectedBeverage();
                const beverageName = beverage?.dataset.beverageName || '';
                const volumeMl = beverage?.dataset.volumeMl || '';
                const volNum = Number(volumeMl);
                const volFormatted = volNum >= 1000
                    ? (volNum / 1000).toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) + 'L'
                    : volNum > 0 ? volumeMl + 'ml' : '';
                const beveragePart = beverageName && volFormatted ? `${beverageName} ${volFormatted}` : beverageName;

                let promotionDescription = '';

                if (productName && beveragePart) {
                    promotionDescription = `${productName} + ${beveragePart}`;
                } else if (productName) {
                    promotionDescription = productName;
                } else if (beveragePart) {
                    promotionDescription = beveragePart;
                }

                if (titleInput) titleInput.value = promotionDescription;

                if (titleDisplay) {
                    if (productName && beveragePart) {
                        titleDisplay.innerHTML = `${productName} <span class="text-green-500">➕</span> ${beveragePart}`;
                    } else if (promotionDescription) {
                        titleDisplay.textContent = promotionDescription;
                    } else {
                        titleDisplay.textContent = 'Selecione um produto e uma bebida';
                    }
                }
            };

            const getDefaultProductPrice = (product, options) => {
                if (options.length > 0) {
                    return options.reduce((max, option) => Math.max(max, Number(option.price || 0)), 0);
                }

                return Number(product?.dataset.basePrice || 0);
            };

            const updateProductCards = () => {
                const selectedSlug = slugSelect.value;

                productInputs.forEach((input) => {
                    const label = input.closest('label')?.querySelector('[data-product-price-label]');
                    const productName = input.dataset.productName || '';
                    const options = JSON.parse(input.dataset.priceOptions || '[]');
                    const selectedOption = options.find((option) => option.slug === selectedSlug);
                    const displayPrice = selectedOption
                        ? Number(selectedOption.price || 0)
                        : getDefaultProductPrice(input, options);

                    if (label) {
                        label.textContent = `${productName} - R$ ${formatCurrency(displayPrice)}`;
                    }
                });
            };

            const updateReferencePrice = () => {
                const product = getSelectedProduct();
                const options = product ? JSON.parse(product.dataset.priceOptions || '[]') : [];
                const selectedOption = options.find((option) => option.slug === slugSelect.value);
                const productPrice = selectedOption
                    ? Number(selectedOption.price || 0)
                    : getDefaultProductPrice(product, options);
                const total = productPrice + getSelectedBeveragePrice();

                priceField.value = formatCurrency(total);
                updateProductCards();
            };

            productInputs.forEach((input) => input.addEventListener('change', () => { updateReferencePrice(); updateTitle(); }));
            beverageInputs.forEach((input) => input.addEventListener('change', () => { updateReferencePrice(); updateTitle(); }));
            slugSelect.addEventListener('change', updateReferencePrice);

            updateReferencePrice();
            updateTitle();
        });
    </script>
</x-app-layout>
