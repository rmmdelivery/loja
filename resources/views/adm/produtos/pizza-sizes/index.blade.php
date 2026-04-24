<x-app-layout>
    <x-slot name="header">

        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Tamanhos por classe
                </h2>
            </div>

            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                <a href="{{ route('adm.produtos.index', absolute: false) }}"
                   class="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                    Voltar aos produtos
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6 space-y-4">
            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc ms-5 space-y-0.5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('adm.produtos.pizza-sizes.index', absolute: false) }}" class="space-y-4">
                <div class="rounded-lg border border-gray-200 bg-white p-3 sm:p-4">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                        <div>
                            <x-input-label for="class_id" value="Classe" />
                            <select
                                id="class_id"
                                name="class_id"
                                class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                onchange="this.form.submit()"
                            >
                                @foreach(($classes ?? []) as $class)
                                    <option value="{{ $class->id }}" @selected((int) $selectedClassId === (int) $class->id)>
                                        {{ $class->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-700 hover:bg-gray-50 md:w-auto">
                                Filtrar
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            @if (! $isPizzaClass)
                <form method="POST" action="{{ route('adm.produtos.pizza-sizes.store', absolute: false) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="catalog_class_id" value="{{ (int) $selectedClassId }}">

                    <div id="pizza_sizes_box" class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-sm font-medium text-amber-900">Novo tamanho global</p>
                                <p class="mt-0.5 text-xs text-amber-800">Estes tamanhos ficam disponiveis para a classe selecionada na organizacao/unidade.</p>
                            </div>
                        </div>

                        {{-- Campos para outras classes (peso / quantidade) --}}
                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,0.6fr)_auto] sm:items-end">
                            <div>
                                <x-input-label for="lib_name" value="Nome" />
                                <x-text-input id="lib_name" name="name" type="text" class="mt-1 block w-full" placeholder="Ex.: Pequeno" :value="old('name')" required />
                            </div>

                            <div>
                                <x-input-label for="lib_type" value="Tipo" />
                                <select
                                    id="lib_type"
                                    name="type"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                    required
                                >
                                    <option value="">Selecione</option>
                                    <option value="peso" @selected(old('type') === 'peso')>Peso</option>
                                    <option value="quantidade" @selected(old('type') === 'quantidade')>Quantidade</option>
                                </select>
                                <x-input-error :messages="$errors->get('type')" class="mt-2" />
                            </div>

                            <div>
                                <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-md border border-amber-300 bg-white px-4 text-sm font-semibold text-amber-900 hover:bg-amber-100 sm:w-auto">
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            @else
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 sm:p-4">
                    <div>
                        <p class="text-sm font-medium text-amber-900">Tamanhos fixos de pizza</p>
                        <p class="mt-0.5 text-xs text-amber-800">Os nomes sao imutaveis e nao e permitido criar novos tamanhos. So edite fatias, centimetros e sabores na ordem definida.</p>
                    </div>

                    <div class="mt-4 space-y-3">
                        @forelse ($sizes as $size)
                            <form method="POST" action="{{ route('adm.produtos.pizza-sizes.update', $size['id'], absolute: false) }}" class="rounded-lg border border-amber-100 bg-white p-3 sm:p-4">
                                @csrf
                                @method('PUT')

                                <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1.2fr)_repeat(3,minmax(0,0.8fr))_auto] lg:items-end">
                                    <div>
                                        <x-input-label :for="'size_name_'.$size['id']" value="Nome" />
                                        <x-text-input :id="'size_name_'.$size['id']" type="text" class="mt-1 block w-full bg-gray-100" :value="$size['name']" readonly disabled />
                                    </div>

                                    <div>
                                        <x-input-label :for="'size_slice_count_'.$size['id']" value="Fatias" />
                                        <x-text-input :id="'size_slice_count_'.$size['id']" name="slice_count" type="number" min="1" step="1" inputmode="numeric" class="mt-1 block w-full" :value="$size['slice_count']" required />
                                    </div>

                                    <div>
                                        <x-input-label :for="'size_diameter_cm_'.$size['id']" value="Centimetros" />
                                        <x-text-input :id="'size_diameter_cm_'.$size['id']" name="diameter_cm" type="number" min="1" step="0.01" inputmode="decimal" class="mt-1 block w-full" :value="$size['diameter_cm']" required />
                                    </div>

                                    <div>
                                        <x-input-label :for="'size_flavors_allowed_'.$size['id']" value="Sabores" />
                                        <x-text-input :id="'size_flavors_allowed_'.$size['id']" name="flavors_allowed" type="number" min="1" step="1" inputmode="numeric" class="mt-1 block w-full" :value="$size['flavors_allowed']" required />
                                    </div>

                                    <div>
                                        <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-4 text-sm font-semibold text-amber-900 hover:bg-amber-100 lg:w-auto">
                                            Salvar
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @empty
                            <div class="rounded-md border border-dashed border-amber-300 px-3 py-3 text-sm text-amber-900">
                                Nenhum tamanho fixo de pizza foi encontrado para esta unidade.
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif

            @if (! $isPizzaClass)
                <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-4 py-4 sm:px-5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-base font-semibold text-gray-900">Tamanhos globais cadastrados</p>
                                <p class="mt-1 text-sm text-gray-500">Estes dados sao aplicados no cadastro de produto da classe selecionada.</p>
                            </div>
                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ $sizes->count() }} tamanho(s)</span>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5">
                        @if ($sizes->isEmpty())
                            <div class="rounded-md border border-dashed border-gray-300 px-3 py-3 text-sm text-gray-500">
                                Nenhum tamanho global cadastrado ainda.
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                @foreach ($sizes as $size)
                                    <div class="rounded-lg border border-amber-100 bg-amber-50/50 p-4">
                                        <p class="truncate text-base font-semibold text-gray-900">{{ $size['name'] }}</p>

                                        <div class="mt-3 flex flex-wrap gap-2 text-xs text-gray-600">
                                            @if (!empty($size['type']))
                                                <span class="rounded-full bg-white px-2.5 py-1 capitalize">{{ $size['type'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
