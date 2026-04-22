<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap gap-2 items-center justify-between sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Novo produto
                </h2>
                <p class="mt-0.5 hidden xs:block text-[10px] sm:text-xs text-gray-500">
                    resources\views\adm\produtos\create.blade.php
                </p>
            </div>

            <div class="w-full xs:w-auto">
                @if(Route::has('adm.produtos.index'))
                    <div class="flex flex-col xs:flex-row gap-2">
                        <a href="{{ route('adm.produtos.pizza-sizes.index', absolute: false) }}"
                           class="w-full xs:w-auto inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100">
                            Tamanhos de pizza
                        </a>
                        <a href="{{ route('adm.produtos.index', absolute: false) }}"
                           class="w-full xs:w-auto inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                            Voltar ao catálogo
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-4" data-product-create-page>
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6">
            @if (($successMessage ?? session('success')))
                <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    {{ $successMessage ?? session('success') }}
                </div>
            @endif

            @if (($errorMessage ?? session('error')))
                <div class="mb-4 rounded-lg bg-red-50 text-red-800 px-4 py-3 border border-red-200">
                    {{ $errorMessage ?? session('error') }}
                </div>
            @endif

            @if (($debugError ?? session('debug_error')))
                <div class="mb-4 rounded-lg bg-amber-50 text-amber-900 px-4 py-3 border border-amber-200">
                    <p class="font-semibold">Diagnóstico do cadastro</p>
                    <pre class="mt-2 whitespace-pre-wrap text-sm font-sans">{{ $debugError ?? session('debug_error') }}</pre>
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

            @php
                $extraCategoryOptions = collect($classes ?? [])
                    ->map(static function ($class): array {
                        return [
                            'value' => (string) $class->id,
                            'label' => (string) $class->name,
                        ];
                    })
                    ->values()
                    ->all();

                $oldExtras = old('extras', request('extras', []));
                $storedExtras = $storedAdditionals ?? [];
                $defaultExtraCategory = (string) (data_get($extraCategoryOptions, '0.value') ?? '');

                $normalizedExtras = collect($extraCategoryOptions)
                    ->mapWithKeys(static function (array $option) use ($oldExtras, $storedExtras): array {
                        $category = (string) ($option['value'] ?? '');
                        $rows = data_get($oldExtras, $category, data_get($storedExtras, $category, []));

                        if (!is_array($rows)) {
                            $rows = [];
                        }

                        $normalizedRows = array_values(array_filter(array_map(static function ($row): ?array {
                            if (!is_array($row)) {
                                return null;
                            }

                            $name = trim((string) ($row['name'] ?? ''));
                            $price = trim((string) ($row['price'] ?? ''));

                            if ($name === '' && $price === '') {
                                return null;
                            }

                            return [
                                'name' => $name,
                                'price' => $price,
                            ];
                        }, $rows)));

                        return [$category => $normalizedRows];
                    })
                    ->all();

                $oldPizzaSizes = old('sizes', request('sizes', []));

                if (!is_array($oldPizzaSizes)) {
                    $oldPizzaSizes = [];
                }

                $normalizedPizzaSizes = array_values(array_filter(array_map(static function ($row): ?array {
                    if (!is_array($row)) {
                        return null;
                    }

                    $name = trim((string) ($row['name'] ?? ''));
                    $sliceCount = trim((string) ($row['slice_count'] ?? ''));
                    $diameterCm = trim((string) ($row['diameter_cm'] ?? ''));
                    $flavorsAllowed = trim((string) ($row['flavors_allowed'] ?? ''));

                    if ($name === '' && $sliceCount === '' && $diameterCm === '' && $flavorsAllowed === '') {
                        return null;
                    }

                    return [
                        'name' => $name,
                        'slice_count' => $sliceCount,
                        'diameter_cm' => $diameterCm,
                        'flavors_allowed' => $flavorsAllowed,
                        'price' => trim((string) ($row['price'] ?? '')),
                    ];
                }, $oldPizzaSizes)));

                $normalizedGlobalPizzaSizes = collect($globalPizzaSizes ?? [])
                    ->filter(static fn($row): bool => is_array($row))
                    ->map(static function (array $row): array {
                        return [
                            'name' => trim((string) ($row['name'] ?? '')),
                            'slice_count' => trim((string) ($row['slice_count'] ?? '')),
                            'diameter_cm' => trim((string) ($row['diameter_cm'] ?? '')),
                            'flavors_allowed' => trim((string) ($row['flavors_allowed'] ?? '')),
                            'price' => '',
                        ];
                    })
                    ->filter(static function (array $row): bool {
                        return $row['name'] !== ''
                            && $row['slice_count'] !== ''
                            && $row['diameter_cm'] !== ''
                            && $row['flavors_allowed'] !== '';
                    })
                    ->values()
                    ->all();

                if ($normalizedPizzaSizes === []) {
                    $normalizedPizzaSizes = $normalizedGlobalPizzaSizes;
                }

                $classSlugById = collect($classes ?? [])
                    ->mapWithKeys(static fn($class): array => [(string) $class->id => (string) $class->slug])
                    ->all();
            @endphp

            <div
                x-data="{
                    activeCard: 'products',
                    name: '',
                    price: 0,
                    cost: 0,
                    catalogClassId: @js((string) old('catalog_class_id', request('catalog_class_id'))),
                    classSlugById: @js($classSlugById),
                    categoryOptions: @js($extraCategoryOptions),
                    extraCategory: @js($defaultExtraCategory),
                    globalPizzaSizes: @js($normalizedGlobalPizzaSizes),
                    extraDraft: {
                        name: '',
                        price: '',
                    },
                    extras: @js($normalizedExtras),
                    pizzaSizes: @js($normalizedPizzaSizes),
                    init() {
                        this.pizzaSizes = this.pizzaSizes.map((size) => ({
                            ...size,
                            locked: String(size.price || '').trim() !== '',
                        }));
                    },
                    get isPizzaSelected() {
                        const slug = this.classSlugById[this.catalogClassId] ?? '';
                        return slug === 'pizza' || slug === 'pizzas';
                    },
                    get margin() {
                        const p = parseFloat(this.price) || 0;
                        const c = parseFloat(this.cost) || 0;
                        if (p <= 0) return 0;
                        return Math.max(0, ((p - c) / p) * 100).toFixed(2);
                    },
                    setActiveCard(card) {
                        this.activeCard = card;
                    },
                    addExtra() {
                        if (!this.extraCategory || !this.extras[this.extraCategory]) {
                            return;
                        }

                        const name = this.extraDraft.name.trim();
                        const price = String(this.extraDraft.price || '').trim();

                        if (!name && !price) {
                            return;
                        }

                        this.extras[this.extraCategory].push({ name, price });
                        this.extraDraft = { name: '', price: '' };
                    },
                    removeExtra(category, index) {
                        this.extras[category].splice(index, 1);
                    },
                    unlockPizzaSize(index) {
                        const current = this.pizzaSizes[index];

                        if (!current) {
                            return;
                        }

                        this.pizzaSizes[index].locked = false;
                    },
                    categoryLabel(category) {
                        return this.categoryOptions.find((option) => option.value === category)?.label ?? category;
                    }
                }"
                class="space-y-4"
            >
                <form
                    id="product-create-form"
                    data-submission-form="product"
                    method="POST"
                    action="{{ route('adm.produtos.store', absolute: false) }}"
                    enctype="multipart/form-data"
                    class="space-y-4"
                >
                    @csrf

                    <section class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm sm:rounded-lg">
                        <button
                            type="button"
                            class="flex w-full items-start justify-between gap-4 px-4 py-4 text-left sm:px-5"
                            @click="setActiveCard('products')"
                        >
                            <div>
                                <p class="text-base font-semibold text-gray-900">Produtos</p>
                                <p class="mt-1 text-sm text-gray-500">Formulário principal do produto, imagem e tamanhos.</p>
                            </div>

                            <div class="mt-1 flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 text-gray-500 transition"
                                 :class="activeCard === 'products' ? 'rotate-180 border-gray-900 text-gray-900' : ''">
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.512a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>

                        <div x-show="activeCard === 'products'" x-transition.opacity.duration.150ms class="border-t border-gray-100 px-4 py-4 sm:px-5 sm:py-5">
                            <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:col-span-2">
                                    <div class="md:col-span-2">
                                        <x-input-label for="product_name" value="Nome do produto" />
                                        <x-text-input
                                            id="product_name"
                                            name="name"
                                            x-model="name"
                                            type="text"
                                            class="mt-1 block w-full"
                                            required
                                            autocomplete="off"
                                            :value="old('name', request('name'))"
                                        />
                                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                    </div>

                                    <div>
                                        <x-input-label for="product_sku" value="SKU" />
                                        <x-text-input
                                            id="product_sku"
                                            name="sku"
                                            type="text"
                                            class="mt-1 block w-full"
                                            maxlength="100"
                                            placeholder="Ex.: 12584"
                                            autocomplete="off"
                                            :value="old('sku', request('sku'))"
                                        />
                                        <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between gap-3">
                                            <x-input-label for="catalog_class_id" value="Classe" />
                                            <a href="{{ route('adm.catalogo.estrutura.index', absolute: false) }}#nova-classe"
                                               class="inline-flex items-center rounded-md border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                                Cadastrar classe
                                            </a>
                                        </div>
                                        <select
                                            id="catalog_class_id"
                                            name="catalog_class_id"
                                            x-model="catalogClassId"
                                            class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                            required
                                        >
                                            <option value="">Selecione</option>
                                            @foreach(($classes ?? []) as $class)
                                                <option
                                                    value="{{ $class->id }}"
                                                    data-slug="{{ $class->slug }}"
                                                    @selected((string) old('catalog_class_id', request('catalog_class_id')) === (string) $class->id)
                                                >
                                                    {{ $class->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-input-error :messages="$errors->get('catalog_class_id')" class="mt-2" />
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between gap-3">
                                            <x-input-label for="catalog_subclass_id" value="Subclasse" />
                                            <a href="{{ route('adm.catalogo.estrutura.index', absolute: false) }}#nova-subclasse"
                                               class="inline-flex items-center rounded-md border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                                Cadastrar subclasse
                                            </a>
                                        </div>
                                        <select
                                            id="catalog_subclass_id"
                                            name="catalog_subclass_id"
                                            class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                        >
                                            <option value="">Selecione (opcional)</option>
                                            @foreach(($classes ?? []) as $class)
                                                @foreach($class->subclasses as $subclass)
                                                    <option
                                                        value="{{ $subclass->id }}"
                                                        data-class-id="{{ $class->id }}"
                                                        @selected((string) old('catalog_subclass_id', request('catalog_subclass_id')) === (string) $subclass->id)
                                                    >
                                                        {{ $subclass->name }}
                                                    </option>
                                                @endforeach
                                            @endforeach
                                        </select>
                                        <x-input-error :messages="$errors->get('catalog_subclass_id')" class="mt-2" />
                                    </div>

                                    <div>
                                        <x-input-label for="product_price" value="Preço de venda (R$)" />
                                        <x-text-input
                                            id="product_price"
                                            name="price"
                                            x-model="price"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            inputmode="decimal"
                                            class="mt-1 block w-full"
                                            required
                                            :value="old('price', request('price'))"
                                        />
                                        <x-input-error :messages="$errors->get('price')" class="mt-2" />
                                    </div>

                                    <div>
                                        <x-input-label for="product_cost_price" value="Custo (R$) — não aparece na vitrine" />
                                        <x-text-input
                                            id="product_cost_price"
                                            name="cost_price"
                                            x-model="cost"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            inputmode="decimal"
                                            class="mt-1 block w-full"
                                            :value="old('cost_price', request('cost_price'))"
                                        />
                                        <x-input-error :messages="$errors->get('cost_price')" class="mt-2" />
                                    </div>

                                    <div>
                                        <x-input-label value="Margem estimada" />
                                        <div class="mt-1 flex h-10 items-center rounded-md border border-gray-300 bg-gray-50 px-3 text-gray-700">
                                            <span class="tabular-nums" x-text="margin + ' %'"></span>
                                        </div>
                                    </div>

                                    <div class="md:col-span-2">
                                        <x-input-label for="product_description" value="Descrição" />
                                        <textarea
                                            id="product_description"
                                            name="description"
                                            rows="5"
                                            class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                        >{{ old('description', request('description')) }}</textarea>
                                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                    </div>

                                    <div class="md:col-span-2" x-show="isPizzaSelected" x-transition.opacity.duration.150ms>
                                        <div id="pizza_sizes_box" class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                                            <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                                <div>
                                                    <p class="text-sm font-medium text-amber-900">Tamanhos da pizza</p>
                                                    <p class="mt-0.5 text-xs text-amber-800">Campos globais da unidade para Nome, Fatias, Centimetros e Sabores.</p>
                                                </div>
                                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-medium text-amber-900" x-text="`${pizzaSizes.length} tamanho(s)`"></span>
                                            </div>

                                            <x-input-error :messages="$errors->get('sizes')" class="mt-2" />

                                            <ol class="mt-3 grid grid-cols-1 gap-2 text-sm text-gray-700 md:grid-cols-2 xl:grid-cols-3">
                                                <template x-if="pizzaSizes.length === 0">
                                                    <li class="rounded-md border border-dashed border-amber-200 px-3 py-2 text-amber-800 md:col-span-2 xl:col-span-3">
                                                        Nenhum tamanho cadastrado ainda.
                                                    </li>
                                                </template>

                                                <template x-for="(size, index) in pizzaSizes" :key="`pizza-size-${index}`">
                                                    <li class="rounded-md border border-amber-100 bg-white px-3 py-3">
                                                        <div class="flex items-start justify-between gap-2">
                                                            <div class="min-w-0 flex-1">
                                                                <p class="font-semibold text-gray-900" x-text="size.name || 'Sem nome'"></p>
                                                            </div>

                                                            <div class="w-24 shrink-0">
                                                                <x-input-label x-bind:for="`pizza-size-price-${index}`" value="Valor em reais" class="sr-only" />
                                                                <x-text-input x-bind:id="`pizza-size-price-${index}`" type="number" min="0" max="100" step="0.01" inputmode="decimal" class="block w-full" x-model="size.price" x-bind:readonly="size.locked" x-bind:class="size.locked ? 'bg-gray-50 text-gray-600' : ''" placeholder="100,00" />
                                                            </div>
                                                        </div>

                                                        <div class="mt-2 text-right">
                                                            <span
                                                                role="button"
                                                                tabindex="0"
                                                                class="inline-flex cursor-pointer items-center text-xs font-semibold text-amber-900 underline underline-offset-2"
                                                                @click="unlockPizzaSize(index)"
                                                                @keydown.enter.prevent="unlockPizzaSize(index)"
                                                                @keydown.space.prevent="unlockPizzaSize(index)"
                                                            >
                                                                Editar
                                                            </span>
                                                        </div>
                                                    </li>
                                                </template>
                                            </ol>

                                            <template x-for="(size, index) in pizzaSizes" :key="`pizza-size-hidden-${index}`">
                                                <div>
                                                    <input type="hidden" :name="`sizes[${index}][name]`" :value="size.name">
                                                    <input type="hidden" :name="`sizes[${index}][slice_count]`" :value="size.slice_count">
                                                    <input type="hidden" :name="`sizes[${index}][diameter_cm]`" :value="size.diameter_cm">
                                                    <input type="hidden" :name="`sizes[${index}][flavors_allowed]`" :value="size.flavors_allowed">
                                                    <input type="hidden" :name="`sizes[${index}][price]`" :value="size.price">
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label class="flex items-center gap-2">
                                            <input type="hidden" name="active" value="0">
                                            <x-checkbox name="active" checked />
                                            <span class="text-sm text-gray-700">Ativo (aparece na vitrine)</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="lg:pl-2">
                                    <div class="rounded-lg border border-dashed border-gray-300 p-3 lg:sticky lg:top-4">
                                        <div class="aspect-square w-full overflow-hidden rounded-lg bg-gray-100">
                                            <img
                                                id="product_image_preview"
                                                src="{{ old('image_url', request('image_url')) ?: 'https://picsum.photos/seed/placeholder/640/640' }}"
                                                alt="Pré-visualização"
                                                class="h-full w-full object-cover"
                                                loading="lazy"
                                                x-on:error="$event.target.src = 'https://picsum.photos/seed/placeholder/640/640'"
                                            >
                                        </div>

                                        <div class="mt-3">
                                            <x-input-label for="product_image_file" value="Upload de imagem" />
                                            <input
                                                id="product_image_file"
                                                type="file"
                                                name="image"
                                                accept="image/*"
                                                class="mt-1 block w-full text-sm file:mr-3 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-gray-50"
                                            >
                                            <x-input-error :messages="$errors->get('image')" class="mt-2" />
                                        </div>

                                        <div class="mt-3">
                                            <x-input-label for="product_image_url" value="ou URL da imagem" />
                                            <x-text-input
                                                id="product_image_url"
                                                name="image_url"
                                                type="text"
                                                class="mt-1 block w-full"
                                                placeholder="https://..."
                                                inputmode="url"
                                                autocomplete="off"
                                                :value="old('image_url', request('image_url'))"
                                            />
                                            <x-input-error :messages="$errors->get('image_url')" class="mt-2" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="flex flex-col gap-2 xs:flex-row xs:items-center">
                        <x-primary-button class="w-full justify-center xs:w-auto">Salvar produto</x-primary-button>
                        <a href="{{ route('adm.produtos.index', absolute: false) }}"
                           class="inline-flex w-full justify-center rounded-md border px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 xs:w-auto">
                            Ver todos
                        </a>
                    </div>
                </form>

                <form
                    id="product-additionals-form"
                    data-submission-form="additionals"
                    method="POST"
                    action="{{ route('adm.produtos.additionals.store', absolute: false) }}"
                    class="space-y-4"
                >
                    @csrf

                    <section class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm sm:rounded-lg">
                        <button
                            type="button"
                            class="flex w-full items-start justify-between gap-4 px-4 py-4 text-left sm:px-5"
                            @click="setActiveCard('extras')"
                        >
                            <div>
                                <p class="text-base font-semibold text-gray-900">Adicionais</p>
                                <p class="mt-1 text-sm text-gray-500">Cadastre adicionais por categoria. Este card começa fechado.</p>
                            </div>

                            <div class="mt-1 flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 text-gray-500 transition"
                                 :class="activeCard === 'extras' ? 'rotate-180 border-gray-900 text-gray-900' : ''">
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.512a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>

                        <div x-show="activeCard === 'extras'" x-transition.opacity.duration.150ms class="border-t border-gray-100 px-4 py-4 sm:px-5 sm:py-5">
                            <div class="space-y-4">
                                <div class="grid grid-cols-1 gap-3 xl:grid-cols-[220px_minmax(0,1fr)] xl:items-center">
                                    <div>
                                        <x-input-label for="extra_category_select" value="Selecione" />
                                        <select
                                            id="extra_category_select"
                                            x-model="extraCategory"
                                            class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                            x-bind:disabled="categoryOptions.length === 0"
                                        >
                                            <option value="">Selecione:</option>
                                            <template x-for="option in categoryOptions" :key="option.value">
                                                <option x-bind:value="option.value" x-text="option.label"></option>
                                            </template>
                                        </select>
                                    </div>

                                    <div>
                                        <x-input-label for="extra_name_input" value="Adicionar item" />
                                        <div class="mt-1 flex flex-wrap items-center gap-2 xl:flex-nowrap">
                                            <span class="shrink-0 text-sm text-gray-600">Nome do adicional:</span>
                                            <x-text-input
                                                id="extra_name_input"
                                                type="text"
                                                maxlength="20"
                                                class="block min-w-0 flex-1"
                                                placeholder="Nome"
                                                x-model="extraDraft.name"
                                            />

                                            <span class="shrink-0 text-sm text-gray-600">Valor:</span>
                                            <x-text-input
                                                id="extra_price_input"
                                                type="number"
                                                min="0"
                                                max="999"
                                                step="0.01"
                                                inputmode="decimal"
                                                class="block w-28"
                                                placeholder="999,00"
                                                x-model="extraDraft.price"
                                            />

                                            <button
                                                type="button"
                                                class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-gray-300 bg-white text-lg font-semibold text-gray-900 hover:bg-gray-50"
                                                @click="addExtra()"
                                                aria-label="Adicionar adicional"
                                            >
                                                +
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-sm font-semibold text-gray-900">
                                            Lista: <span x-text="categoryLabel(extraCategory)"></span>
                                        </p>
                                        <span class="text-xs text-gray-500" x-text="extraCategory && extras[extraCategory] ? `${extras[extraCategory].length} item(ns)` : '0 item(ns)'"></span>
                                    </div>

                                    <ol class="mt-3 space-y-2 text-sm text-gray-700">
                                        <template x-if="!extraCategory">
                                            <li class="rounded-md border border-dashed border-gray-300 px-3 py-2 text-gray-500">
                                                Selecione uma classe para visualizar os adicionais.
                                            </li>
                                        </template>

                                        <template x-if="extraCategory && extras[extraCategory] && extras[extraCategory].length === 0">
                                            <li class="rounded-md border border-dashed border-gray-300 px-3 py-2 text-gray-500">
                                                Nenhum adicional cadastrado nesta classe.
                                            </li>
                                        </template>

                                        <template x-for="(item, index) in (extraCategory && extras[extraCategory] ? extras[extraCategory] : [])" :key="`${extraCategory}-${index}`">
                                            <li class="flex items-center justify-between gap-3 rounded-md border border-gray-200 bg-white px-3 py-2">
                                                <div class="min-w-0">
                                                    <span class="font-medium" x-text="`${index + 1}. ${item.name || 'Sem nome'}`"></span>
                                                    <span class="ml-2 text-gray-500" x-text="item.price ? `R$ ${item.price}` : 'Sem valor'"></span>
                                                </div>

                                                <button
                                                    type="button"
                                                    class="inline-flex h-8 items-center justify-center rounded-md border border-gray-300 px-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
                                                    @click="removeExtra(extraCategory, index)"
                                                >
                                                    Remover
                                                </button>
                                            </li>
                                        </template>
                                    </ol>
                                </div>

                                <template x-for="category in Object.keys(extras)" :key="`${category}-hidden`">
                                    <div>
                                        <input type="hidden" name="extra_category_ids[]" x-bind:value="category">
                                        <template x-for="(item, index) in extras[category]" :key="`${category}-input-${index}`">
                                            <div>
                                                <input type="hidden" x-bind:name="`extras[${category}][${index}][name]`" x-bind:value="item.name">
                                                <input type="hidden" x-bind:name="`extras[${category}][${index}][price]`" x-bind:value="item.price">
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <div class="flex flex-col gap-2 xs:flex-row xs:items-center">
                                    <x-primary-button class="w-full justify-center xs:w-auto">Salvar adicionais</x-primary-button>
                                </div>
                            </div>
                        </div>
                    </section>
                </form>
            </div>

            @if(auth()->user()?->hasRole('desenvolvedor'))
                <x-submission-report-card
                    class="mt-4"
                    :report="$submissionReport ?? null"
                />
            @endif

            {{-- Dicas de toque para mobile (opcional, não exibido em telas grandes) --}}
            <p class="mt-3 text-xs text-gray-500 sm:hidden">
                Dica: toque nos campos para abrir o teclado numérico/decimal onde aplicável.
            </p>
        </div>
    </div>

</x-app-layout>
