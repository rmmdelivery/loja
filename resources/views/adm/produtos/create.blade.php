<x-app-layout>
    @php
        $selectedCreateCard = request('card') === 'extras' ? 'extras' : 'products';
    @endphp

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
                            Cadastrar Variedades
                        </a>
                        @if ($selectedCreateCard === 'extras')
                            <a href="{{ route('adm.produtos.create', ['card' => 'products'], absolute: false) }}"
                               class="w-full xs:w-auto inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100">
                                Cadastrar Produtos
                            </a>
                        @else
                            <a href="{{ route('adm.produtos.create', ['card' => 'extras'], absolute: false) }}#product-additionals-form"
                               class="w-full xs:w-auto inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100">
                                Cadastrar Adicionais
                            </a>
                        @endif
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

                $extraSubclassOptions = collect($classes ?? [])
                    ->flatMap(static function ($class) {
                        return collect($class->subclasses ?? [])->map(static function ($subclass) use ($class): array {
                            return [
                                'value' => (string) $subclass->id,
                                'label' => (string) $subclass->name,
                                'classValue' => (string) $class->id,
                                'classLabel' => (string) $class->name,
                            ];
                        });
                    })
                    ->values()
                    ->all();

                $oldExtras = old('extras', request('extras', []));
                $storedExtras = $storedAdditionals ?? [];
                $defaultExtraCategory = (string) (data_get($extraCategoryOptions, '0.value') ?? '');
                $defaultExtraSubclass = (string) (collect($extraSubclassOptions)->firstWhere('classValue', $defaultExtraCategory)['value'] ?? '');

                $normalizedExtras = collect($extraSubclassOptions)
                    ->mapWithKeys(static function (array $option) use ($oldExtras, $storedExtras): array {
                        $subclass = (string) ($option['value'] ?? '');
                        $rows = data_get($oldExtras, $subclass, data_get($storedExtras, $subclass, []));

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

                        return [$subclass => $normalizedRows];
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
                    $type = trim((string) ($row['type'] ?? ''));
                    $sliceCount = trim((string) ($row['slice_count'] ?? ''));
                    $diameterCm = trim((string) ($row['diameter_cm'] ?? ''));
                    $flavorsAllowed = trim((string) ($row['flavors_allowed'] ?? ''));

                    if ($name === '' && $type === '' && $sliceCount === '' && $diameterCm === '' && $flavorsAllowed === '') {
                        return null;
                    }

                    return [
                        'name' => $name,
                        'type' => $type,
                        'slice_count' => $sliceCount,
                        'diameter_cm' => $diameterCm,
                        'flavors_allowed' => $flavorsAllowed,
                        'price' => trim((string) ($row['price'] ?? '')),
                    ];
                }, $oldPizzaSizes)));

                $normalizedSizeTemplatesByClass = collect($sizeTemplatesByClass ?? [])
                    ->mapWithKeys(static function ($rows, $classId): array {
                        $normalizedRows = collect(is_array($rows) ? $rows : [])
                            ->map(static function ($row): array {
                                return [
                                    'name' => trim((string) ($row['name'] ?? '')),
                                    'type' => trim((string) ($row['type'] ?? '')),
                                    'slice_count' => trim((string) ($row['slice_count'] ?? '')),
                                    'diameter_cm' => trim((string) ($row['diameter_cm'] ?? '')),
                                    'flavors_allowed' => trim((string) ($row['flavors_allowed'] ?? '')),
                                    'price' => trim((string) ($row['price'] ?? '')),
                                ];
                            })
                            ->filter(static function (array $row): bool {
                                $isPizzaTemplate = $row['slice_count'] !== ''
                                    && $row['flavors_allowed'] !== '';

                                $isNonPizzaTemplate = $row['slice_count'] === ''
                                    && $row['flavors_allowed'] === '';

                                return $row['name'] !== '' && ($isPizzaTemplate || $isNonPizzaTemplate);
                            })
                            ->values()
                            ->all();

                        return [(string) $classId => $normalizedRows];
                    })
                    ->all();

                $selectedClassId = (string) old('catalog_class_id', request('catalog_class_id'));

                if ($normalizedPizzaSizes === [] && $selectedClassId !== '') {
                    $normalizedPizzaSizes = $normalizedSizeTemplatesByClass[$selectedClassId] ?? [];
                }

                $classSlugById = collect($classes ?? [])
                    ->mapWithKeys(static fn($class): array => [(string) $class->id => (string) $class->slug])
                    ->all();
            @endphp

            <div
                x-data="{
                    activeCard: @js($selectedCreateCard),
                    name: '',
                    catalogClassId: @js((string) old('catalog_class_id', request('catalog_class_id'))),
                    classSlugById: @js($classSlugById),
                    categoryOptions: @js($extraCategoryOptions),
                    subclassOptions: @js($extraSubclassOptions),
                    extraCategory: @js($defaultExtraCategory),
                    extraSubclass: @js($defaultExtraSubclass),
                    sizeTemplatesByClass: @js($normalizedSizeTemplatesByClass),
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

                        if (this.pizzaSizes.length === 0) {
                            this.loadSizeTemplatesForSelectedClass();
                        }
                    },
                    get isSizeClassSelected() {
                        const slug = this.classSlugById[this.catalogClassId] ?? '';
                        return slug !== '' && slug !== 'bebidas';
                    },
                    get isPizzaClass() {
                        const slug = this.classSlugById[this.catalogClassId] ?? '';
                        return slug === 'pizza' || slug === 'pizzas';
                    },
                    setActiveCard(card) {
                        this.activeCard = card;
                    },
                    setExtraCategory(category) {
                        this.extraCategory = category;
                        const firstSubclass = this.filteredSubclassOptions[0]?.value || '';
                        this.extraSubclass = firstSubclass;
                    },
                    get filteredSubclassOptions() {
                        return this.subclassOptions.filter((option) => option.classValue === this.extraCategory);
                    },
                    addExtra() {
                        if (!this.extraSubclass || !this.extras[this.extraSubclass]) {
                            return;
                        }

                        const name = this.extraDraft.name.trim();
                        const price = String(this.extraDraft.price || '').trim();

                        if (!name && !price) {
                            return;
                        }

                        this.extras[this.extraSubclass].push({ name, price });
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
                    loadSizeTemplatesForSelectedClass() {
                        const templates = this.sizeTemplatesByClass[this.catalogClassId] || [];

                        this.pizzaSizes = templates.map((size) => ({
                            ...size,
                            locked: String(size.price || '').trim() !== '',
                        }));
                    },
                    categoryLabel(category) {
                        return this.categoryOptions.find((option) => option.value === category)?.label ?? category;
                    },
                    subclassLabel(subclass) {
                        const option = this.subclassOptions.find((item) => item.value === subclass);
                        return option ? `${option.classLabel} • ${option.label}` : subclass;
                    }
                }"
                class="space-y-4"
            >
                @if ($selectedCreateCard === 'extras')
                    @include('adm.produtos._form-additionals')
                @else
                    @include('adm.produtos._form-product')
                @endif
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
