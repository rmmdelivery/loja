<div id="product-ajax-feedback" class="hidden"></div>

<form
    id="product-create-form"
    data-submission-form="product"
    method="POST"
    action="{{ route('adm.produtos.store', absolute: false) }}"
    enctype="multipart/form-data"
    class="space-y-4"
>
    @csrf

    <section class="rounded-md border border-gray-200 bg-white shadow-sm max-h-[calc(100vh-180px)] flex flex-col">
        <div class="px-3 py-3 sm:px-4 sm:py-4 overflow-y-auto flex-1">
            <div class="grid min-w-0 grid-cols-1 gap-1.5 sm:gap-2 xl:grid-cols-2">
                <div class="grid min-w-0 grid-cols-1 gap-2 md:grid-cols-2 xl:col-span-1">
                    <div>
                        <x-input-label for="product_name" value="Nome do produto" class="text-xs" />
                        <x-text-input
                            id="product_name"
                            name="name"
                            x-model="name"
                            type="text"
                            class="mt-0 block h-9 w-full px-2 text-sm"
                            required
                            autocomplete="off"
                            :value="old('name', request('name'))"
                        />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <label for="product_sku" class="block text-xs font-medium text-gray-700">
                            SKU <span class="text-[10px] text-gray-400">(gerado automaticamente)</span>
                        </label>
                        <div class="mt-0.5 flex items-center gap-2">
                            <x-text-input
                                id="product_sku"
                                name="sku"
                                type="text"
                                class="block h-8 w-[7ch] min-w-[7ch] px-1.5 py-0 text-center text-sm font-mono"
                                maxlength="100"
                                autocomplete="off"
                                :value="old('sku', request('sku') ?? ($nextSku ?? ''))"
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
                                    @selected((string) old('catalog_class_id', request('catalog_class_id')) === (string) $class->id)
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
                                        @selected((string) old('catalog_subclass_id', request('catalog_subclass_id')) === (string) $subclass->id)
                                    >
                                        {{ $subclass->name }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('catalog_subclass_id')" class="mt-2" />
                    </div>

                    <div class="md:col-span-2">
                        <x-input-label for="product_description" value="Descrição" class="text-xs" />
                        <textarea
                            id="product_description"
                            name="description"
                            rows="2"
                            class="mt-0 block w-full resize-y rounded-md border-gray-300 text-sm leading-tight py-1 focus:border-gray-400 focus:ring-0"
                        >{{ old('description', request('description')) }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>

                    <div class="md:col-span-2" x-show="isSizeClassSelected" x-transition.opacity.duration.150ms>
                        <div id="pizza_sizes_box" class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                            <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <p class="text-sm font-medium text-amber-900">Valores</p>
                                </div>
                                <span
                                    role="button"
                                    tabindex="0"
                                    class="text-xs font-semibold text-amber-900 underline underline-offset-2 cursor-pointer hover:text-amber-800"
                                    @click="document.location.href = '/adm/produtos/tamanhos-pizza'"
                                    @keydown.enter.prevent="document.location.href = '/adm/produtos/tamanhos-pizza'"
                                    @keydown.space.prevent="document.location.href = '/adm/produtos/tamanhos-pizza'"
                                >
                                    Editar
                                </span>
                            </div>

                            <x-input-error :messages="$errors->get('sizes')" class="mt-2" />

                            <ol class="mt-3 grid grid-cols-1 gap-1.5 text-sm text-gray-700 md:grid-cols-2 xl:grid-cols-3">
                                <template x-if="pizzaSizes.length === 0">
                                    <li class="rounded-md border border-dashed border-amber-200 px-3 py-2 text-amber-800 md:col-span-2 xl:col-span-3">
                                        <a href="/adm/produtos/tamanhos-pizza" class="font-semibold hover:underline">Cadastre tamanhos para começar</a>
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
                                            <x-input-label x-bind:for="`pizza-size-price-${index}`" value="Valor em reais" class="sr-only" />
                                            <x-text-input x-bind:id="`pizza-size-price-${index}`" type="number" min="0" max="999" step="0.01" inputmode="decimal" class="block h-8 w-full px-2 text-sm" x-model="size.price" x-bind:readonly="size.locked" x-bind:class="size.locked ? 'bg-gray-50 text-gray-600' : ''" placeholder="999,00" />
                                        </div>
                                    </li>
                                </template>
                            </ol>

                            <div class="mt-2 text-center">
                                <span
                                    role="button"
                                    tabindex="0"
                                    class="inline-flex cursor-pointer items-center text-xs font-semibold text-amber-900 underline underline-offset-2 hover:text-amber-800"
                                    @click="document.location.href = '/adm/produtos/tamanhos-pizza'"
                                    @keydown.enter.prevent="document.location.href = '/adm/produtos/tamanhos-pizza'"
                                    @keydown.space.prevent="document.location.href = '/adm/produtos/tamanhos-pizza'"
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

                    <div class="md:col-span-2">
                        <label class="flex items-center gap-2">
                            <input type="hidden" name="active" value="0">
                            <x-checkbox name="active" checked />
                            <span class="text-sm text-gray-700">Ativo (aparece na vitrine)</span>
                        </label>
                    </div>
                </div>

                <div class="min-w-0 xl:pl-2">
                    <div class="rounded-lg border border-dashed border-gray-300 p-3 xl:sticky xl:top-4">
                        @php
                            $currentCreateImageSource = old('image_source', request('image_url') ? 'url' : 'none');
                            $currentCreatePreview = old('image_url', request('image_url')) ?: 'https://picsum.photos/seed/placeholder/640/640';
                        @endphp
                        <input type="hidden" name="image_source" id="product_image_source" value="{{ $currentCreateImageSource }}">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-start">
                            <div class="aspect-square w-full max-w-[128px] sm:max-w-[152px] xl:max-w-[176px] overflow-hidden rounded-lg bg-gray-100">
                                <img
                                    id="product_image_preview"
                                    src="{{ $currentCreatePreview }}"
                                    alt="Pré-visualização"
                                    class="h-full w-full object-cover"
                                    loading="lazy"
                                    x-on:error="$event.target.src = 'https://picsum.photos/seed/placeholder/640/640'"
                                >
                            </div>

                            <div class="min-w-0">
                                <x-input-label for="product_image_file" value="Upload de imagem" class="text-xs" />
                                <input
                                    id="product_image_file"
                                    type="file"
                                    name="image"
                                    accept="image/*"
                                    class="mt-1 block w-full text-xs file:mr-2 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-2 file:py-1 file:text-xs file:font-medium hover:file:bg-gray-50"
                                >
                                <p class="mt-1 text-xs text-gray-500">
                                    A imagem será redimensionada para 1254x1254 pixels automaticamente
                                </p>
                                <x-input-error :messages="$errors->get('image')" class="mt-2" />

                                <div class="mt-3">
                                    <x-input-label for="product_image_url" value="ou URL da imagem" class="text-xs" />
                                    <x-text-input
                                        id="product_image_url"
                                        name="image_url"
                                        type="text"
                                        class="mt-1 block h-9 w-full px-2 text-sm"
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
            </div>
        </div>
    </section>

    <div class="border-t border-gray-200 px-3 py-2 bg-white sticky bottom-0 flex flex-col gap-2 xs:flex-row xs:items-center">
        <x-primary-button id="product-submit-btn" class="w-full justify-center px-2 py-1.5 text-xs xs:w-auto">
            <span id="product-submit-label">Salvar produto</span>
            <span id="product-submit-spinner" class="hidden ml-2">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
            </span>
        </x-primary-button>
    </div>

</form>
