<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-3">
            <div class="w-full">
                @if(Route::has('adm.produtos.index'))
                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                        <a href="{{ route('adm.catalogo.estrutura.index', absolute: false) }}#nova-classe"
                           class="inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-2 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-100">
                            Cadastrar Classes
                        </a>
                        <a href="{{ route('adm.produtos.pizza-sizes.index', absolute: false) }}"
                           class="inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-2 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-100">
                            Cadastrar Variedades
                        </a>

                        @if ($selectedCreateCard === 'extras')
                            <a href="{{ route('adm.produtos.create', ['card' => 'products'], absolute: false) }}"
                               class="inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-2 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-100">
                                Cadastrar Produtos
                            </a>
                        @else
                            <a href="{{ route('adm.produtos.create', ['card' => 'extras'], absolute: false) }}#product-additionals-form"
                               class="inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-2 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-100">
                                Cadastrar Adicionais
                            </a>
                        @endif

                        <a href="{{ route('adm.produtos.index', absolute: false) }}"
                           class="inline-flex items-center justify-center rounded-md border px-2 py-1.5 text-xs font-medium hover:bg-gray-50">
                            Voltar ao catálogo
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="pt-[5px] pb-24 overflow-x-hidden sm:pb-4" data-product-create-page>
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6 overflow-x-hidden">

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

            <div
                x-data="{
                    activeCard: @js($selectedCreateCard),
                    catalogClassId: @js($selectedClassId),
                    classSlugById: @js($classSlugById),
                    isPizzaClassById: @js($isPizzaClassById ?? []),
                    isSizeClassSelectedById: @js($isSizeClassSelectedById ?? []),
                    categoryOptions: @js($extraCategoryOptions),
                    subclassOptions: @js($extraSubclassOptions),
                    subclassOptionsByClass: @js($extraSubclassOptionsByClass ?? []),
                    categoryLabelById: @js($categoryLabelById ?? []),
                    subclassLabelById: @js($subclassLabelById ?? []),
                    filteredSubclassOptions: [],
                    extraCategory: @js($defaultExtraCategory),
                    extraSubclass: @js($defaultExtraSubclass),
                    sizeTemplatesByClass: @js($normalizedSizeTemplatesByClass),
                    extraDraft: { name: '', price: '' },
                    extras: @js($normalizedExtras),
                    pizzaSizes: @js($normalizedPizzaSizes),

                    init() {
                        this.filteredSubclassOptions = this.subclassOptionsByClass[this.extraCategory] || [];

                        if (this.extraSubclass && !this.filteredSubclassOptions.some((option) => option.value === this.extraSubclass)) {
                            this.extraSubclass = this.filteredSubclassOptions[0]?.value || '';
                        }

                        if (this.pizzaSizes.length === 0) {
                            this.loadSizeTemplatesForSelectedClass();
                        }
                    },

                    get isSizeClassSelected() {
                        return Boolean(this.isSizeClassSelectedById[this.catalogClassId] ?? false);
                    },

                    get isPizzaClass() {
                        return Boolean(this.isPizzaClassById[this.catalogClassId] ?? false);
                    },

                    setActiveCard(card) {
                        this.activeCard = card;
                    },

                    setExtraCategory(category) {
                        this.extraCategory = category;
                        this.filteredSubclassOptions = this.subclassOptionsByClass[category] || [];
                        this.extraSubclass = this.filteredSubclassOptions[0]?.value || '';
                    },

                    addExtra() {
                        if (!this.extraSubclass || !Array.isArray(this.extras[this.extraSubclass])) return;

                        const name = this.extraDraft.name.trim();
                        const price = String(this.extraDraft.price || '').trim();

                        if (!name && !price) return;

                        this.extras = {
                            ...this.extras,
                            [this.extraSubclass]: [
                                ...this.extras[this.extraSubclass],
                                { name, price }
                            ]
                        };

                        this.extraDraft = { name: '', price: '' };
                    },

                    removeExtra(category, index) {
                        const rows = Array.isArray(this.extras[category]) ? this.extras[category] : [];

                        this.extras = {
                            ...this.extras,
                            [category]: rows.filter((_, i) => i !== index)
                        };
                    },

                    unlockPizzaSize(index) {
                        this.pizzaSizes = this.pizzaSizes.map((item, i) =>
                            i === index ? { ...item, locked: false } : item
                        );
                    },

                    loadSizeTemplatesForSelectedClass() {
                        const templates = this.sizeTemplatesByClass[this.catalogClassId] || [];

                        this.pizzaSizes = templates.map(size => ({
                            ...size,
                            locked: Boolean(size.locked)
                        }));
                    },

                    categoryLabel(category) {
                        return this.categoryLabelById[category] ?? category;
                    },

                    subclassLabel(subclass) {
                        return this.subclassLabelById[subclass] ?? subclass;
                    }
                }"
                class="space-y-4 min-w-0"
            >
                @includeWhen($selectedCreateCard === 'extras', 'adm.produtos._form-additionals')
                @includeWhen($selectedCreateCard !== 'extras', 'adm.produtos._form-product')
            </div>

            @if(auth()->user()?->hasRole('desenvolvedor'))
                <x-submission-report-card class="mt-4" :report="$submissionReport ?? null" />
            @endif

            <p class="mt-3 text-xs text-gray-500 sm:hidden">
                Dica: toque nos campos para abrir o teclado numérico/decimal onde aplicável.
            </p>
        </div>
    </div>

    @if ($selectedCreateCard !== 'extras')
        <div id="product-ajax-feedback-mobile" class="hidden fixed bottom-[76px] left-0 right-0 z-50 sm:hidden">
            <div class="mx-auto w-full max-w-6xl px-3">
                <div class="rounded-lg border px-4 py-3 text-sm shadow-lg"></div>
            </div>
        </div>

        <div class="fixed bottom-0 left-0 right-0 z-50 sm:hidden">
            <div class="mx-auto w-full max-w-6xl px-3 pb-3">
                <x-primary-button form="product-create-form" id="product-submit-btn-mobile" class="w-full justify-center rounded-xl bg-green-600 px-3 py-3 text-sm font-extrabold normal-case tracking-normal shadow-lg transition hover:bg-green-700 focus:bg-green-700 active:scale-95 active:bg-green-800 sm:hidden">
                    <span id="product-submit-label-mobile">Salvar produto</span>
                    <span id="product-submit-spinner-mobile" class="hidden ml-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                        </svg>
                    </span>
                </x-primary-button>
            </div>
        </div>
    @endif
</x-app-layout>
