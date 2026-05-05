<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Editar produto
                </h2>
            </div>

            <div class="w-full sm:w-auto">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <a href="{{ route('adm.produtos.pizza-sizes.index', absolute: false) }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100">
                        Tamanhos de pizza
                    </a>
                    <a href="{{ route('adm.produtos.index', absolute: false) }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                        Voltar ao catálogo
                    </a>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-4" data-product-edit-page>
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

                    @php
                        $oldPizzaSizes = old('sizes', $pizzaSizes ?? []);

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
                            $price = trim((string) ($row['price'] ?? ''));

                            if ($name === '' && $type === '' && $sliceCount === '' && $diameterCm === '' && $flavorsAllowed === '' && $price === '') {
                                return null;
                            }

                            return [
                                'name' => $name,
                                'type' => $type,
                                'slice_count' => $sliceCount,
                                'diameter_cm' => $diameterCm,
                                'flavors_allowed' => $flavorsAllowed,
                                'price' => $price,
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

                        $selectedClassId = (string) old('catalog_class_id', $product->catalog_class_id);

                        if ($normalizedPizzaSizes === [] && $selectedClassId !== '') {
                            $normalizedPizzaSizes = $normalizedSizeTemplatesByClass[$selectedClassId] ?? [];
                        }

                        $classSlugById = collect($classes ?? [])
                            ->mapWithKeys(static fn($class): array => [(string) $class->id => (string) $class->slug])
                            ->all();
                    @endphp

                    <div
                        x-data="{
                            name: @js(old('name', $product->name)),
                            sku:  @js(old('sku',  $product->sku)),
                            catalogClassId: @js((string) old('catalog_class_id', $product->catalog_class_id)),
                            classSlugById: @js($classSlugById),
                            sizeTemplatesByClass: @js($normalizedSizeTemplatesByClass),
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
                            }
                        }"
                    >
                        <form
                            method="POST"
                            action="{{ route('adm.produtos.update', $product, false) }}"
                            enctype="multipart/form-data"
                            class="space-y-4"
                        >
                            @csrf @method('PUT')
                            <section class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm sm:rounded-lg">
                                <div class="px-4 py-4 sm:px-5 sm:py-5">
                                    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3">
                                        {{-- Coluna esquerda: campos --}}
                                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:col-span-2">
                                    {{-- Nome --}}
                                    <div>
                                        <x-input-label for="edit_product_name" value="Nome do produto" />
                                        <x-text-input
                                            id="edit_product_name"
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
                                        <x-input-label for="edit_product_sku" value="SKU (opcional)" />
                                        <x-text-input
                                            id="edit_product_sku"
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
                                        <x-input-label for="catalog_class_id" value="Classe" />
                                        <select
                                            id="catalog_class_id"
                                            name="catalog_class_id"
                                            x-model="catalogClassId"
                                            @change="loadSizeTemplatesForSelectedClass()"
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
                                        <x-input-label for="catalog_subclass_id" value="Subclasse" />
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

                                    {{-- Descrição --}}
                                    <div class="md:col-span-2">
                                        <x-input-label for="edit_product_description" value="Descrição" />
                                        <textarea
                                            id="edit_product_description"
                                            name="description"
                                            rows="5"
                                            class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                        >{{ old('description', $product->description) }}</textarea>
                                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                    </div>

                                    <div class="md:col-span-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                        Somente tamanhos com preço acima de R$ 0,00 aparecem na vitrine.
                                    </div>

                                    <div class="md:col-span-2" x-show="isSizeClassSelected" x-transition.opacity.duration.150ms>
                                        <div id="pizza_sizes_box" class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                                            <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                                <div>
                                                    <p class="text-sm font-medium text-amber-900">Tamanhos por classe</p>
                                                    <p class="mt-0.5 text-xs text-amber-800" x-text="isPizzaClass ? 'Campos globais da unidade para Nome, Fatias, Centimetros e Sabores.' : 'Campos globais da unidade para Nome e Tipo (peso ou quantidade).' "></p>
                                                </div>
                                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-medium text-amber-900" x-text="(Array.isArray(pizzaSizes) ? pizzaSizes.length : {{ collect($normalizedPizzaSizes ?? [])->count() }}) + ' tamanho(s)'">{{ collect($normalizedPizzaSizes ?? [])->count() }} tamanho(s)</span>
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
                                                                <template x-if="isPizzaClass">
                                                                    <p class="mt-0.5 text-[11px] text-gray-500">
                                                                        <span x-text="size.slice_count ? size.slice_count + ' fatias' : ''"></span>
                                                                        <span x-show="size.slice_count && size.diameter_cm"> · </span>
                                                                        <span x-text="size.diameter_cm ? size.diameter_cm + ' cm' : ''"></span>
                                                                        <span x-show="size.diameter_cm && size.flavors_allowed"> · </span>
                                                                        <span x-text="size.flavors_allowed ? size.flavors_allowed + ' sabores' : ''"></span>
                                                                    </p>
                                                                </template>
                                                                <template x-if="!isPizzaClass">
                                                                    <p class="mt-0.5 text-[11px] text-gray-500" x-text="size.type || ''"></p>
                                                                </template>
                                                            </div>

                                                            <div class="w-24 shrink-0">
                                                                <x-input-label x-bind:for="`edit-pizza-size-price-${index}`" value="Valor em reais" class="sr-only" />
                                                                <x-text-input x-bind:id="`edit-pizza-size-price-${index}`" type="number" min="0" max="999" step="0.01" inputmode="decimal" class="block w-full" x-model="size.price" x-bind:readonly="size.locked" x-bind:class="size.locked ? 'bg-gray-50 text-gray-600' : ''" placeholder="999,00" />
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
                                                    <input type="hidden" :name="`sizes[${index}][type]`" :value="size.type || ''">
                                                    <input type="hidden" :name="`sizes[${index}][slice_count]`" :value="size.slice_count">
                                                    <input type="hidden" :name="`sizes[${index}][diameter_cm]`" :value="size.diameter_cm">
                                                    <input type="hidden" :name="`sizes[${index}][flavors_allowed]`" :value="size.flavors_allowed">
                                                    <input type="hidden" :name="`sizes[${index}][price]`" :value="size.price">
                                                </div>
                                            </template>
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
                                                    @php
                                                        $currentEditImageSource = old('image_source', $product->image_path ? 'upload' : ($product->image_url ? 'url' : 'none'));
                                                        $currentEditPreview = old('image_url', $product->cover_url) ?: 'https://picsum.photos/seed/placeholder/640/640';
                                                    @endphp
                                                    <input type="hidden" name="image_source" id="product_image_source" value="{{ $currentEditImageSource }}">
                                                    <div class="aspect-square w-full overflow-hidden rounded-lg bg-gray-100">
                                                        <img
                                                            id="product_image_preview"
                                                            src="{{ $currentEditPreview }}"
                                                            alt="Pré-visualização"
                                                            class="h-full w-full object-cover"
                                                            loading="lazy"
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
                                                        <p class="mt-1 text-xs text-gray-500">
                                                            A imagem será redimensionada para 1254x1254 pixels automaticamente
                                                        </p>
                                                        <x-input-error :messages="$errors->get('image')" class="mt-2" />
                                                    </div>

                                                    <div class="mt-3">
                                                        <x-input-label for="product_image_url" value="ou URL da imagem" />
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
                                        </div>
                                    </div>
                                </div>
                                </section>

                                <div class="relative z-10 flex flex-col gap-2 border-t border-transparent bg-white pt-2 xs:flex-row xs:items-center">
                                <x-primary-button class="w-full justify-center xs:w-auto">Salvar alterações</x-primary-button>
                                <a href="{{ route('adm.produtos.index', absolute: false) }}"
                                   class="inline-flex w-full justify-center rounded-md border px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 xs:w-auto">
                                    Cancelar
                                </a>
                            </div>
                        </form>
                    </div>

                    <script>
                        (() => {
                            const preview = document.getElementById('product_image_preview');
                            const fileInput = document.getElementById('product_image_file');
                            const urlInput = document.getElementById('product_image_url');
                            const sourceInput = document.getElementById('product_image_source');

                            if (!preview || !fileInput || !urlInput || !sourceInput) {
                                return;
                            }

                            const initialPreview = preview.getAttribute('src') || 'https://picsum.photos/seed/placeholder/640/640';
                            const placeholder = 'https://picsum.photos/seed/placeholder/640/640';
                            const TARGET_SIZE = 1254;
                            const QUALITY = 0.85;

                            /**
                             * Redimensiona uma imagem mantendo a proporção
                             */
                            function resizeImage(file) {
                                return new Promise((resolve) => {
                                    const reader = new FileReader();
                                    reader.onload = (event) => {
                                        const img = new Image();
                                        img.onload = () => {
                                            const canvas = document.createElement('canvas');
                                            const ctx = canvas.getContext('2d');

                                            if (!ctx) {
                                                resolve(file);
                                                return;
                                            }

                                            // Calcula o novo tamanho mantendo proporção
                                            const { width, height } = img;
                                            const ratio = width / height;

                                            let newWidth = TARGET_SIZE;
                                            let newHeight = TARGET_SIZE;

                                            if (ratio > 1) {
                                                newHeight = Math.round(TARGET_SIZE / ratio);
                                            } else {
                                                newWidth = Math.round(TARGET_SIZE * ratio);
                                            }

                                            canvas.width = TARGET_SIZE;
                                            canvas.height = TARGET_SIZE;

                                            // Desenha imagem centralizada no canvas
                                            const offsetX = (TARGET_SIZE - newWidth) / 2;
                                            const offsetY = (TARGET_SIZE - newHeight) / 2;

                                            const outputType = ['image/png', 'image/webp'].includes(file.type)
                                                ? 'image/webp'
                                                : 'image/jpeg';
                                            const outputExtension = outputType === 'image/webp' ? 'webp' : 'jpg';
                                            const outputName = file.name.replace(/\.[^.]+$/, '') + '.' + outputExtension;

                                            // Desenha a imagem redimensionada e centralizada
                                            ctx.drawImage(img, offsetX, offsetY, newWidth, newHeight);

                                            // Converte para blob
                                            canvas.toBlob(
                                                (blob) => {
                                                    if (blob) {
                                                        // Cria um novo arquivo com a imagem redimensionada
                                                        const resizedFile = new File([blob], outputName, { type: outputType });
                                                        resolve(resizedFile);
                                                    } else {
                                                        resolve(file);
                                                    }
                                                },
                                                outputType,
                                                outputType === 'image/webp' ? 0.8 : QUALITY
                                            );
                                        };
                                        img.onerror = () => {
                                            resolve(file);
                                        };
                                        img.src = String(event.target?.result || '');
                                    };
                                    reader.onerror = () => {
                                        resolve(file);
                                    };
                                    reader.readAsDataURL(file);
                                });
                            }

                            fileInput.addEventListener('change', async () => {
                                const [file] = fileInput.files || [];

                                if (!file) {
                                    return;
                                }

                                sourceInput.value = 'upload';

                                // Redimensiona a imagem
                                const resizedFile = await resizeImage(file);

                                // Cria um DataTransfer para atualizar o FileList
                                const dataTransfer = new DataTransfer();
                                dataTransfer.items.add(resizedFile);
                                fileInput.files = dataTransfer.files;

                                // Atualiza a preview
                                const reader = new FileReader();
                                reader.onload = (event) => {
                                    preview.src = String(event.target?.result || placeholder);
                                };
                                reader.readAsDataURL(resizedFile);
                            });

                            urlInput.addEventListener('input', () => {
                                const value = urlInput.value.trim();

                                if (value === '') {
                                    if (sourceInput.value === 'url') {
                                        preview.src = initialPreview;
                                    }
                                    return;
                                }

                                sourceInput.value = 'url';
                                preview.src = value;
                            });

                            preview.addEventListener('error', () => {
                                preview.src = placeholder;
                            });
                        })();
                    </script>

                </div> {{-- /p --}}
            </div> {{-- /card --}}
        </div> {{-- /container --}}
    </div>
</x-app-layout>
