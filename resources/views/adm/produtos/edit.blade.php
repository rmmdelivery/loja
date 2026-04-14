<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Editar produto
                </h2>
                <p class="mt-0.5 text-[10px] sm:text-xs text-gray-500">
                    resources\views\adm\produtos\edit.blade.php
                </p>
            </div>

            <div class="w-full sm:w-auto">
                <a href="{{ route('adm.produtos.index', absolute: false) }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                    Voltar ao catálogo
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6">
            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-4 sm:p-5">

                    {{-- Mensagens de feedback --}}
                    @if (session('success') || session('status'))
                        <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                            {{ session('success') ?? session('status') }}
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="mb-4 rounded-lg bg-red-50 text-red-800 px-4 py-3 border border-red-200">
                            {{ session('error') }}
                        </div>
                    @endif
                    @if (session('debug_error'))
                        <div class="mb-4 rounded-lg bg-amber-50 text-amber-900 px-4 py-3 border border-amber-200">
                            <p class="font-semibold">Diagnóstico do produto</p>
                            <pre class="mt-2 whitespace-pre-wrap text-sm font-sans">{{ session('debug_error') }}</pre>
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
                    {{-- /Mensagens de feedback --}}

                    <div
                        x-data="{
                            name: @js(old('name', $product->name)),
                            sku:  @js(old('sku',  $product->sku)),
                            price: @js((string) old('price', $product->price)),
                            cost:  @js((string) old('cost_price', $product->cost_price)),
                            get margin() {
                                const p = parseFloat(this.price) || 0;
                                const c = parseFloat(this.cost) || 0;
                                if (p <= 0) return 0;
                                return Math.max(0, ((p - c) / p) * 100).toFixed(2);
                            }
                        }"
                    >
                        <form
                            method="POST"
                            action="{{ route('adm.produtos.update', $product, false) }}"
                            enctype="multipart/form-data"
                            class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5"
                        >
                            @csrf @method('PUT')

                            {{-- Coluna esquerda: campos --}}
                            <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                                {{-- Nome --}}
                                <div class="md:col-span-2">
                                    <x-input-label value="Nome do produto" />
                                    <x-text-input
                                        name="name"
                                        x-model="name"
                                        :value="old('name', $product->name)"
                                        type="text"
                                        class="mt-1 block w-full"
                                        required
                                        autocomplete="off"
                                    />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>

                                {{-- SKU --}}
                                <div>
                                    <x-input-label value="SKU (opcional)" />
                                    <x-text-input
                                        name="sku"
                                        x-model="sku"
                                        :value="old('sku', $product->sku)"
                                        type="text"
                                        class="mt-1 block w-full"
                                        maxlength="100"
                                        placeholder="Ex.: 1256"
                                        autocomplete="off"
                                    />
                                    <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label value="Classe" />
                                    <select
                                        id="catalog_class_id"
                                        name="catalog_class_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                        required
                                    >
                                        <option value="">Selecione</option>
                                        @foreach(($classes ?? []) as $class)
                                            <option
                                                value="{{ $class->id }}"
                                                data-slug="{{ $class->slug }}"
                                                @selected((string) old('catalog_class_id', $product->catalog_class_id) === (string) $class->id)
                                            >
                                                {{ $class->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('catalog_class_id')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label value="Subclasse" />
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
                                                    @selected((string) old('catalog_subclass_id', $product->catalog_subclass_id) === (string) $subclass->id)
                                                >
                                                    {{ $subclass->name }}
                                                </option>
                                            @endforeach
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('catalog_subclass_id')" class="mt-2" />
                                </div>

                                {{-- Preço --}}
                                <div>
                                    <x-input-label value="Preço de venda (R$)" />
                                    <x-text-input
                                        name="price"
                                        x-model="price"
                                        :value="old('price', $product->price)"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        inputmode="decimal"
                                        class="mt-1 block w-full"
                                        required
                                    />
                                    <x-input-error :messages="$errors->get('price')" class="mt-2" />
                                </div>

                                {{-- Custo --}}
                                <div>
                                    <x-input-label value="Custo (R$) — não aparece na vitrine" />
                                    <x-text-input
                                        name="cost_price"
                                        x-model="cost"
                                        :value="old('cost_price', $product->cost_price)"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        inputmode="decimal"
                                        class="mt-1 block w-full"
                                    />
                                    <x-input-error :messages="$errors->get('cost_price')" class="mt-2" />
                                </div>

                                {{-- Margem estimada --}}
                                <div>
                                    <x-input-label value="Margem estimada" />
                                    <div class="mt-1 h-10 flex items-center rounded-md border border-gray-300 px-3 text-gray-700 bg-gray-50">
                                        <span class="tabular-nums" x-text="margin + ' %'"></span>
                                    </div>
                                </div>

                                {{-- Descrição --}}
                                <div class="md:col-span-2">
                                    <x-input-label value="Descrição" />
                                    <textarea
                                        name="description"
                                        rows="5"
                                        class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                    >{{ old('description', $product->description) }}</textarea>
                                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                </div>

                                <div id="pizza_sizes_box" class="md:col-span-2 hidden rounded-lg border border-amber-200 bg-amber-50 p-3">
                                    <p class="text-sm font-medium text-amber-900">Tamanhos da pizza</p>
                                    <p class="text-xs text-amber-800 mt-0.5">Preencha apenas os tamanhos que deseja vender.</p>

                                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <x-input-label value="Broto (R$)" />
                                            <x-text-input
                                                name="sizes[broto]"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                inputmode="decimal"
                                                class="mt-1 block w-full"
                                                :value="old('sizes.broto', $sizePrices['broto'] ?? null)"
                                            />
                                            <x-input-error :messages="$errors->get('sizes.broto')" class="mt-2" />
                                        </div>

                                        <div>
                                            <x-input-label value="Normal (R$)" />
                                            <x-text-input
                                                name="sizes[normal]"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                inputmode="decimal"
                                                class="mt-1 block w-full"
                                                :value="old('sizes.normal', $sizePrices['normal'] ?? null)"
                                            />
                                            <x-input-error :messages="$errors->get('sizes.normal')" class="mt-2" />
                                        </div>

                                        <div>
                                            <x-input-label value="Gigante (R$)" />
                                            <x-text-input
                                                name="sizes[gigante]"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                inputmode="decimal"
                                                class="mt-1 block w-full"
                                                :value="old('sizes.gigante', $sizePrices['gigante'] ?? null)"
                                            />
                                            <x-input-error :messages="$errors->get('sizes.gigante')" class="mt-2" />
                                        </div>
                                    </div>
                                </div>

                                {{-- Status (Ativo / Inativo) --}}
                                <div class="md:col-span-2">
                                    <x-input-label value="Status do produto" />
                                    <div class="mt-2 flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-6">
                                        <label class="inline-flex items-center gap-2">
                                            <input type="radio" name="active" value="1"
                                                   @checked((string) old('active', (int) $product->active) === '1')
                                                   class="rounded border-gray-300">
                                            <span class="text-sm text-gray-700">Ativo (aparece na vitrine)</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2">
                                            <input type="radio" name="active" value="0"
                                                   @checked((string) old('active', (int) $product->active) === '0')
                                                   class="rounded border-gray-300">
                                            <span class="text-sm text-gray-700">Inativo</span>
                                        </label>
                                    </div>
                                    <x-input-error :messages="$errors->get('active')" class="mt-2" />
                                </div>
                            </div>

                            {{-- Coluna direita: imagem/preview --}}
                            <div class="lg:pl-2">
                                <div class="rounded-lg border border-dashed border-gray-300 p-3 lg:sticky lg:top-4">
                                    <div class="aspect-square w-full overflow-hidden rounded-lg bg-gray-100">
                                        <img
                                            id="product_image_preview"
                                            src="{{ old('image_url', $product->cover_url) ?: 'https://picsum.photos/seed/placeholder/640/640' }}"
                                            alt="Pré-visualização"
                                            class="h-full w-full object-cover"
                                            loading="lazy"
                                            onerror="this.onerror=null;this.src='https://picsum.photos/seed/placeholder/640/640';"
                                        >
                                    </div>

                                    <div class="mt-3">
                                        <x-input-label value="Upload de imagem" />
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
                                        <x-input-label value="ou URL da imagem" />
                                        <x-text-input
                                            id="product_image_url"
                                            name="image_url"
                                            :value="old('image_url', $product->image_url)"
                                            type="url"
                                            class="mt-1 block w-full"
                                            placeholder="https://..."
                                            autocomplete="off"
                                        />
                                        <x-input-error :messages="$errors->get('image_url')" class="mt-2" />
                                    </div>
                                </div>

                                <div class="mt-4 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                    <x-primary-button class="w-full sm:w-auto justify-center">Salvar alterações</x-primary-button>
                                    <a href="{{ route('adm.produtos.index') }}"
                                       class="w-full sm:w-auto inline-flex justify-center rounded-md border px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                        Cancelar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>

                </div> {{-- /p --}}
            </div> {{-- /card --}}
        </div> {{-- /container --}}
    </div>
</x-app-layout>

<script>
    (() => {
        const classSelect = document.getElementById('catalog_class_id');
        const subclassSelect = document.getElementById('catalog_subclass_id');
        const pizzaSizesBox = document.getElementById('pizza_sizes_box');
        const inputUrl = document.getElementById('product_image_url');
        const inputFile = document.getElementById('product_image_file');
        const preview = document.getElementById('product_image_preview');
        const placeholder = 'https://picsum.photos/seed/placeholder/640/640';

        if (!inputUrl || !preview) return;

        const normalizeUrl = (value) => {
            const raw = (value || '').trim();
            if (!raw) return '';
            if (/^www\./i.test(raw)) return `https://${raw}`;
            return raw;
        };

        const updatePreviewFromUrl = () => {
            const normalized = normalizeUrl(inputUrl.value);
            if (normalized !== '' && normalized !== inputUrl.value) {
                inputUrl.value = normalized;
            }

            preview.src = normalized || placeholder;
        };

        inputUrl.addEventListener('input', updatePreviewFromUrl);
        inputUrl.addEventListener('paste', () => setTimeout(updatePreviewFromUrl, 0));
        inputUrl.addEventListener('blur', updatePreviewFromUrl);

        if (inputFile) {
            inputFile.addEventListener('change', (event) => {
                const file = event.target.files?.[0];
                if (!file) return;
                preview.src = URL.createObjectURL(file);
            });
        }

        preview.addEventListener('error', () => {
            preview.src = placeholder;
        });

        const syncCatalogControls = () => {
            if (!classSelect || !subclassSelect || !pizzaSizesBox) {
                return;
            }

            const selectedClassId = classSelect.value;
            const selectedOption = classSelect.options[classSelect.selectedIndex];
            const selectedSlug = selectedOption?.dataset?.slug ?? '';

            Array.from(subclassSelect.options).forEach((option, index) => {
                if (index === 0) {
                    option.hidden = false;
                    return;
                }

                const optionClassId = option.dataset.classId;
                const visible = !!selectedClassId && optionClassId === selectedClassId;
                option.hidden = !visible;

                if (!visible && option.selected) {
                    subclassSelect.value = '';
                }
            });

            pizzaSizesBox.classList.toggle('hidden', selectedSlug !== 'pizzas');
        };

        if (classSelect) {
            classSelect.addEventListener('change', syncCatalogControls);
            syncCatalogControls();
        }

        if ((inputUrl.value || '').trim() !== '') {
            updatePreviewFromUrl();
        }
    })();
</script>
