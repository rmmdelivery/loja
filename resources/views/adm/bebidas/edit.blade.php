<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap gap-2 items-center justify-between sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Editar bebida
                </h2>
                <p class="mt-0.5 hidden xs:block text-[10px] sm:text-xs text-gray-500">
                    resources\views\adm\bebidas\edit.blade.php
                </p>
            </div>

            <div class="w-full xs:w-auto">
                <a href="{{ route('adm.bebidas.index') }}"
                   class="w-full xs:w-auto inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                    Voltar ao catálogo
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6">
            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-4 sm:p-5">
                    @if (session('success') || session('status'))
                        <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                            {{ session('success') ?? session('status') }}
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

                    <form method="POST" action="{{ route('adm.bebidas.update', $bebida) }}" enctype="multipart/form-data">
                        @csrf @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- Marca --}}
                            <div>
                                <x-input-label value="Marca" />
                                <x-text-input
                                    name="brand"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Ex.: Coca-Cola"
                                    required
                                    :value="old('brand', $bebida->brand)"
                                />
                                <x-input-error :messages="$errors->get('brand')" class="mt-2" />
                            </div>

                            {{-- Sabor/Nome --}}
                            <div>
                                <x-input-label value="Sabor/Produto" />
                                <x-text-input
                                    name="name"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Ex.: Fanta Laranja"
                                    required
                                    :value="old('name', $bebida->name)"
                                />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>

                            {{-- SKU --}}
                            <div>
                                <x-input-label value="SKU (opcional)" />
                                <x-text-input
                                    name="sku"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Ex.: BEB-001"
                                    :value="old('sku', $bebida->sku)"
                                />
                                <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                            </div>

                            {{-- Volume --}}
                            <div>
                                <x-input-label value="Volume (ml)" />
                                <x-text-input
                                    name="volume_ml"
                                    type="number"
                                    min="1"
                                    max="10000"
                                    class="mt-1 block w-full"
                                    placeholder="Ex.: 350"
                                    :value="old('volume_ml', $bebida->volume_ml)"
                                />
                                <x-input-error :messages="$errors->get('volume_ml')" class="mt-2" />
                            </div>

                            {{-- Tipo de Garrafa --}}
                            <div>
                                <x-input-label value="Tipo de embalagem (opcional)" />
                                <select name="package_type" class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0">
                                    <option value="">Selecione</option>
                                    <option value="lata" @selected(old('package_type', $bebida->package_type) === 'lata')>Lata</option>
                                    <option value="garrafa" @selected(old('package_type', $bebida->package_type) === 'garrafa')>Garrafa</option>
                                    <option value="long_neck" @selected(old('package_type', $bebida->package_type) === 'long_neck')>Long neck</option>
                                    <option value="pet" @selected(old('package_type', $bebida->package_type) === 'pet')>PET</option>
                                    <option value="vidro" @selected(old('package_type', $bebida->package_type) === 'vidro')>Vidro</option>
                                    <option value="outro" @selected(old('package_type', $bebida->package_type) === 'outro')>Outro</option>
                                </select>
                                <x-input-error :messages="$errors->get('package_type')" class="mt-2" />
                            </div>

                            {{-- Preço --}}
                            <div>
                                <x-input-label value="Preço de venda (R$)" />
                                <x-text-input
                                    name="price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    class="mt-1 block w-full"
                                    required
                                    :value="old('price', $bebida->price)"
                                />
                                <x-input-error :messages="$errors->get('price')" class="mt-2" />
                            </div>

                            {{-- Custo --}}
                            <div>
                                <x-input-label value="Custo (R$) — não aparece na vitrine" />
                                <x-text-input
                                    name="cost_price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    class="mt-1 block w-full"
                                    :value="old('cost_price', $bebida->cost_price)"
                                />
                                <x-input-error :messages="$errors->get('cost_price')" class="mt-2" />
                            </div>

                            {{-- Descrição --}}
                            <div class="md:col-span-2">
                                <x-input-label value="Descrição" />
                                <textarea
                                    name="description"
                                    rows="4"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                >{{ old('description', $bebida->description) }}</textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                            </div>

                            {{-- Imagem Atual --}}
                            @if ($bebida->image_path || $bebida->image_url)
                                <div class="md:col-span-2">
                                    <x-input-label value="Imagem atual" />
                                    <div class="mt-2">
                                        <img src="{{ $bebida->cover_url }}" alt="" class="h-32 w-32 rounded border object-cover">
                                    </div>
                                </div>
                            @endif

                            {{-- Imagem da Garrafa/Lata --}}
                            <div class="md:col-span-2">
                                <x-input-label value="Alterar imagem (arquivo ou URL)" />
                                <div class="mt-1 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="text-sm text-gray-600">Arquivo</label>
                                        <input
                                            name="image"
                                            type="file"
                                            accept="image/*"
                                            class="mt-1 block w-full rounded-md border-gray-300 file:mr-3 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label class="text-sm text-gray-600">URL</label>
                                        <x-text-input
                                            name="image_url"
                                            type="url"
                                            class="mt-1 block w-full"
                                            placeholder="https://exemplo.com/imagem.jpg"
                                            :value="old('image_url', $bebida->image_url)"
                                        />
                                    </div>
                                </div>
                                <x-input-error :messages="$errors->get('image')" class="mt-2" />
                                <x-input-error :messages="$errors->get('image_url')" class="mt-2" />
                            </div>

                            {{-- Ativo --}}
                            <div class="md:col-span-2">
                                <label class="inline-flex items-center gap-2">
                                    <input type="hidden" name="active" value="0">
                                    <input
                                        type="checkbox"
                                        name="active"
                                        value="1"
                                        class="rounded border-gray-300"
                                        @checked(old('active', $bebida->active))
                                    >
                                    <span class="text-sm text-gray-700">Ativa no catálogo</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-6 flex gap-2">
                            <x-primary-button>Salvar alterações</x-primary-button>
                            <a href="{{ route('adm.bebidas.index') }}"
                               class="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                                Cancelar
                            </a>
                        </div>
                    </form>

                    {{-- Formulário de delete separado --}}
                    <div class="mt-6 border-t pt-6">
                        <p class="text-sm font-medium text-gray-700 mb-3">Zona de perigo</p>
                        <form method="POST" action="{{ route('adm.bebidas.destroy', $bebida) }}" 
                              onsubmit="return confirm('Tem certeza que deseja REMOVER esta bebida? Esta ação não pode ser desfeita.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700">
                                Remover bebida
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
