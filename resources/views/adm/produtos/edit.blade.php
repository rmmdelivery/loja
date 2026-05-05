<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-3">
            <div class="w-full">
                <div class="flex flex-wrap items-center justify-center gap-1.5">
                    <a href="{{ route('adm.produtos.pizza-sizes.index', absolute: false) }}"
                       class="inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-2 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-100">
                        Tamanhos de pizza
                    </a>
                    <a href="{{ route('adm.produtos.index', absolute: false) }}"
                       class="inline-flex items-center justify-center rounded-md border px-2 py-1.5 text-xs font-medium hover:bg-gray-50">
                        Voltar ao catálogo
                    </a>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="pt-[5px] pb-4 overflow-x-hidden" data-product-edit-page>
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6 overflow-x-hidden">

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
                            catalogClassId: @js($selectedClassId),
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
                <section class="rounded-md border border-gray-200 bg-white shadow-sm max-h-[calc(100vh-180px)] flex flex-col">
                    <div class="px-3 py-3 sm:px-4 sm:py-4 overflow-y-auto flex-1">
                        <div class="grid min-w-0 grid-cols-1 gap-1.5 sm:gap-2 xl:grid-cols-2">
                                        {{-- Coluna esquerda: campos --}}
                            <div class="grid min-w-0 grid-cols-1 gap-2 md:grid-cols-2 xl:col-span-1">
                                    {{-- Nome --}}
                                    <div>
                                        <x-input-label for="edit_product_name" value="Nome do produto" class="text-xs" />
                                        <x-text-input
                                            id="edit_product_name"
                                            name="name"
                                            x-model="name"
                                            :value="old('name', $product->name)"
                                            type="text"
                                            class="mt-0 block h-9 w-full px-2 text-sm"
                                            required
                                            autocomplete="off"
                                        />
                                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                    </div>

                                    {{-- SKU --}}
                                    <div>
                                        <label for="edit_product_sku" class="block text-xs font-medium text-gray-700">
                                            SKU <span class="text-[10px] text-gray-400">(não pode ser alterado)</span>
                                        </label>
                                        <div class="mt-0.5 flex items-center gap-2">
                                            <x-text-input
                                                id="edit_product_sku"
                                                name="sku"
                                                x-model="sku"
                                                :value="old('sku', $product->sku)"
                                                type="text"
                                                class="block h-8 w-[7ch] min-w-[7ch] px-1.5 py-0 text-center text-sm font-mono"
                                                maxlength="100"
                                                autocomplete="off"
                                                readonly
                                                disabled
                                            />
                                        </div>
                                        <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                                    </div>

                                    <div>
                                        <x-input-label for="catalog_class_id" value="Classe" class="text-xs" />
                                        <select
                                            id="catalog_class_id"
                                            name="catalog_class_id"
                                            x-model="catalogClassId"
                                            @change="loadSizeTemplatesForSelectedClass()"
                                            class="mt-0 block h-9 w-full rounded-md border-gray-300 px-2 text-sm focus:border-gray-400 focus:ring-0"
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
                                        <x-input-label for="catalog_subclass_id" value="Subclasse" class="text-xs" />
                                        <select
                                            id="catalog_subclass_id"
                                            name="catalog_subclass_id"
                                            class="mt-0 block h-9 w-full rounded-md border-gray-300 px-2 text-sm focus:border-gray-400 focus:ring-0"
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
                                        <x-input-label for="edit_product_description" value="Descrição" class="text-xs" />
                                        <textarea
                                            id="edit_product_description"
                                            name="description"
                                            rows="2"
                                            class="mt-0 block w-full resize-y rounded-md border-gray-300 text-sm leading-tight py-1 focus:border-gray-400 focus:ring-0"
                                        >{{ old('description', $product->description) }}</textarea>
                                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                    </div>

                                    <div class="md:col-span-2" x-show="isSizeClassSelected" x-transition.opacity.duration.150ms>
                                        <div id="pizza_sizes_box" class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                                            <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                                <div>
                                                    <p class="text-sm font-medium text-amber-900">Valores</p>
                                                </div>
                                            </div>

                                            <x-input-error :messages="$errors->get('sizes')" class="mt-2" />

                                            <ol class="mt-3 grid grid-cols-1 gap-1.5 text-sm text-gray-700 md:grid-cols-2 xl:grid-cols-3">
                                                <template x-if="pizzaSizes.length === 0">
                                                    <li class="rounded-md border border-dashed border-amber-200 px-3 py-2 text-amber-800 md:col-span-2 xl:col-span-3">
                                                        <a
                                                            href="/adm/produtos/tamanhos-pizza"
                                                            x-bind:href="catalogClassId ? `/adm/produtos/tamanhos-pizza?class_id=${catalogClassId}` : '/adm/produtos/tamanhos-pizza'"
                                                            class="font-semibold hover:underline"
                                                        >Cadastre tamanhos para começar</a>
                                                    </li>
                                                </template>

                                                <template x-for="(size, index) in pizzaSizes" :key="`pizza-size-${index}`">
                                                    <li class="rounded-md border border-amber-100 bg-white px-2.5 py-2">
                                                        <p class="font-semibold text-gray-900" x-text="size.name || 'Sem nome'"></p>
                                                        <template x-if="isPizzaClass">
                                                            <p class="mt-0 text-[11px] text-gray-500">
                                                                <span x-text="size.slice_count ? size.slice_count + ' fatias' : ''"></span>
                                                                <span x-show="size.slice_count && size.diameter_cm"> · </span>
                                                                <span x-text="size.diameter_cm ? size.diameter_cm + ' cm' : ''"></span>
                                                                <span x-show="size.diameter_cm && size.flavors_allowed"> · </span>
                                                                <span x-text="size.flavors_allowed ? size.flavors_allowed + ' sabores' : ''"></span>
                                                            </p>
                                                        </template>
                                                        <template x-if="!isPizzaClass">
                                                            <p class="mt-0 text-[11px] text-gray-500" x-text="size.type || ''"></p>
                                                        </template>

                                                        <div class="mt-1.5">
                                                            <x-input-label x-bind:for="`edit-pizza-size-price-${index}`" value="Valor em reais" class="sr-only" />
                                                            <x-text-input x-bind:id="`edit-pizza-size-price-${index}`" type="number" min="0" max="999" step="0.01" inputmode="decimal" class="block h-8 w-full px-2 text-sm" x-model="size.price" x-bind:readonly="size.locked" x-bind:class="size.locked ? 'bg-gray-50 text-gray-600' : ''" placeholder="999,00" />
                                                        </div>
                                                    </li>
                                                </template>
                                            </ol>

                                            <div class="mt-2 text-center">
                                                <span
                                                    role="button"
                                                    tabindex="0"
                                                    class="inline-flex cursor-pointer items-center text-xs font-semibold text-amber-900 underline underline-offset-2 hover:text-amber-800"
                                                    @click="document.location.href = catalogClassId ? `/adm/produtos/tamanhos-pizza?class_id=${catalogClassId}` : '/adm/produtos/tamanhos-pizza'"
                                                    @keydown.enter.prevent="document.location.href = catalogClassId ? `/adm/produtos/tamanhos-pizza?class_id=${catalogClassId}` : '/adm/produtos/tamanhos-pizza'"
                                                    @keydown.space.prevent="document.location.href = catalogClassId ? `/adm/produtos/tamanhos-pizza?class_id=${catalogClassId}` : '/adm/produtos/tamanhos-pizza'"
                                                >
                                                    Editar
                                                </span>
                                            </div>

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
                                                    <input type="hidden" name="image_source" id="product_image_source" value="{{ $currentEditImageSource }}">
                                                    <div class="aspect-square w-full overflow-hidden rounded-lg bg-gray-100">
                                                        <img
                                                    </div>
                                            </div>
                                                            alt="Pré-visualização"
                                                            class="h-full w-full object-cover"
                                            <div class="min-w-0 xl:pl-2">
                                                <div class="rounded-lg border border-dashed border-gray-300 p-3 xl:sticky xl:top-4">
                                                    </div>
                                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-start">
                                                        <div class="aspect-square w-full max-w-[128px] sm:max-w-[152px] xl:max-w-[176px] overflow-hidden rounded-lg bg-gray-100">
                                                            <img
                                                                id="product_image_preview"
                                                                src="{{ $currentEditPreview }}"
                                                                alt="Pré-visualização"
                                                                class="h-full w-full object-cover"
                                                                loading="lazy"
                                                            >
                                                        </div>

                                                        <div class="min-w-0">
                                                            <x-input-label for="product_image_file" value="Upload de imagem" class="text-xs" />
                                                        </p>
                                                        <x-input-error :messages="$errors->get('image')" class="mt-2" />
                                                    </div>

                                                    <div class="mt-3">
                                                                            class="mt-1 block w-full text-xs file:mr-2 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-2 file:py-1 file:text-xs file:font-medium hover:file:bg-gray-50"
                                                        <x-text-input
                                                            id="product_image_url"
                                                            name="image_url"
                                                            :value="old('image_url', $product->image_url)"
                                                            type="url"
                                                            class="mt-1 block w-full"
                                                            <div class="mt-3">
                                                                <x-input-label for="product_image_url" value="ou URL da imagem" class="text-xs" />
                                                    </div>
                                                </div>
                                        </div>
                                    </div>
                                </div>
                                                                            class="mt-1 block h-9 w-full px-2 text-sm"

                                <div class="relative z-10 flex flex-col gap-2 border-t border-transparent bg-white pt-2 xs:flex-row xs:items-center">
                                <x-primary-button class="w-full justify-center xs:w-auto">Salvar alterações</x-primary-button>
                                <a href="{{ route('adm.produtos.index', absolute: false) }}"
                                                            </div>
                                </a>
                            </div>
                        </form>
                                            </div>
                                        </div>
                                    </div>
                                </section>

                                <div class="border-t border-gray-200 px-3 py-2 bg-white sticky bottom-0 flex flex-col gap-2 xs:flex-row xs:items-center">
                                    <x-primary-button class="w-full justify-center px-2 py-1.5 text-xs xs:w-auto">Salvar alterações</x-primary-button>
                                    <a href="{{ route('adm.produtos.index', absolute: false) }}"
                                                   class="inline-flex w-full justify-center rounded-md border px-2 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 xs:w-auto">
</x-app-layout>

                                </div>
                            </form>
                            </div>

