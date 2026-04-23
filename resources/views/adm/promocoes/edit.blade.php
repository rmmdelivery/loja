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
        $selectedProductPriceSlug = (string) old('product_price_slug', $selectedProductPriceSlug ?? '');
        $selectedProductPriceOptions = collect($selectedProduct?->sizes ?? [])->map(static fn ($size) => [
            'slug' => (string) $size->slug,
            'name' => (string) $size->name,
            'price' => (float) $size->price,
        ])->values();
        $selectedProductPrice = $selectedProductPriceOptions->firstWhere('slug', $selectedProductPriceSlug);
        $selectedReferenceProductPrice = (float) ($selectedProductPrice['price'] ?? $selectedProductPriceOptions->max('price') ?? $selectedProduct?->price ?? 0);
        $referencePrice = number_format(
            $selectedReferenceProductPrice + (float) ($selectedBeverage->price ?? 0),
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

                        <div class="lg:col-span-2 flex flex-col gap-3 rounded-lg border border-gray-200 p-3 md:flex-row md:items-end md:justify-between">
                            <label class="inline-flex items-center gap-2">
                                <input type="hidden" name="active" value="0">
                                <input type="checkbox" name="active" value="1" class="rounded border-gray-300" @checked(old('active', $promotion->active))>
                                <span class="text-sm text-gray-700">Ativar promocao na vitrine hoje</span>
                            </label>

                            <div class="w-full md:max-w-xs">
                                <x-input-label for="product_price_slug" value="Tamanho do produto" />
                                <select
                                    id="product_price_slug"
                                    name="product_price_slug"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm focus:border-gray-400 focus:ring-0"
                                    data-product-price-slug
                                >
                                    <option value="">Usar maior valor ativo do produto</option>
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
                                            data-base-price="{{ number_format((float) $p->price, 2, '.', '') }}"
                                            data-price="{{ number_format((float) $p->price, 2, '.', '') }}"
                                                    data-product-name="{{ $p->name }}"
                                            data-price-options='@json($p->sizes->map(static fn ($size) => ["slug" => (string) $size->slug, "name" => (string) $size->name, "price" => (float) $size->price])->values())'
                                            @checked($selectedProductId === (int) $p->id)
                                        >
                                        <img src="{{ $p->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border">
                                        <span class="text-sm text-gray-700" data-product-price-label>
                                            {{ $p->name }} - R$ {{ number_format($p->price, 2, ',', '.') }}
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

            const getSelectedProduct = () => productInputs.find((input) => input.checked) ?? null;
            const getSelectedBeveragePrice = () => {
                const beverage = beverageInputs.find((input) => input.checked);
                return beverage ? Number(beverage.dataset.price || 0) : 0;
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

            productInputs.forEach((input) => input.addEventListener('change', updateReferencePrice));
            beverageInputs.forEach((input) => input.addEventListener('change', updateReferencePrice));
            slugSelect.addEventListener('change', updateReferencePrice);

            updateReferencePrice();
        });
    </script>
</x-app-layout>
