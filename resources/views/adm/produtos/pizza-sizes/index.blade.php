<x-app-layout>
    <div class="py-4">
        <div class="mx-auto w-full max-w-2xl px-2 space-y-4">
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

                        <div class="flex gap-2">
                            <button type="submit" class="inline-flex h-10 flex-1 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:flex-none sm:w-auto">
                                Filtrar
                            </button>
                            <a href="{{ route('adm.produtos.index', absolute: false) }}" class="inline-flex h-10 flex-1 items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50 sm:flex-none sm:w-auto">
                                Voltar aos produtos
                            </a>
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
                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                            <div>
                                <x-input-label for="lib_name" value="Nome" />
                                <x-text-input id="lib_name" name="name" type="text" class="mt-1 block w-full" placeholder="Ex.: Pequeno" :value="old('name')" required />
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
                <div
                    class="rounded-lg border border-amber-200 bg-amber-50 p-1 sm:p-2"
                    x-data="{
                        saving: false,
                        saved: false,
                        errorMsg: '',
                        async save() {
                            this.saving = true;
                            this.saved = false;
                            this.errorMsg = '';
                            const form = document.getElementById('pizza-sizes-form');
                            const data = new FormData(form);
                            try {
                                const res = await fetch(form.action, {
                                    method: 'POST',
                                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                                    body: data,
                                });
                                const json = await res.json();
                                if (res.ok) {
                                    this.saved = true;
                                    setTimeout(() => this.saved = false, 3000);
                                } else {
                                    this.errorMsg = json.message || 'Erro ao salvar.';
                                }
                            } catch (e) {
                                this.errorMsg = 'Erro de conexão.';
                            } finally {
                                this.saving = false;
                            }
                        }
                    }"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-amber-900">Tamanhos editáveis</p>
                            <p class="mt-0.5 text-xs text-amber-800">“Usar” define se o tamanho fica disponível.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <span x-show="saved" x-transition class="text-sm text-green-700">Salvo com sucesso.</span>
                            <span x-show="errorMsg" x-transition class="text-sm text-red-600" x-text="errorMsg"></span>
                            <button type="button" @click="save()" :disabled="saving" class="inline-flex h-9 items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-4 text-sm font-semibold text-amber-900 hover:bg-amber-100 disabled:opacity-60">
                                <span x-show="!saving">Salvar tudo</span>
                                <span x-show="saving">Salvando...</span>
                            </button>
                        </div>
                    </div>

                    <form id="pizza-sizes-form" method="POST" action="{{ route('adm.produtos.pizza-sizes.batch-update', absolute: false) }}" class="mt-2">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="catalog_class_id" value="{{ (int) $selectedClassId }}">

                        {{-- Cabeçalho das colunas --}}
                        <div class="mb-1 grid grid-cols-[1fr_60px_60px_70px] gap-2 px-2">
                            <span class="text-xs font-medium text-amber-800">Nome</span>
                            <span class="text-center text-xs font-medium text-amber-800">Fatias</span>
                            <span class="text-center text-xs font-medium text-amber-800">Sabores</span>
                            <span class="text-center text-xs font-medium text-amber-800">Usar?</span>
                        </div>

                        <div class="space-y-1.5">
                            @forelse ($sizes as $index => $size)
                                <div
                                    class="rounded border border-amber-100 bg-white px-2 py-1"
                                    x-data="{ rowEnabled: {{ ($size['active'] ?? true) ? 'true' : 'false' }} }"
                                >
                                    <input type="hidden" name="sizes[{{ $index }}][id]" value="{{ $size['id'] }}">
                                    <input type="hidden" name="sizes[{{ $index }}][use_class]" x-ref="useClass{{ $size['id'] }}" value="{{ ($size['active'] ?? true) ? '1' : '0' }}" x-effect="$refs.useClass{{ $size['id'] }}.value = rowEnabled ? 1 : 0">

                                    <div class="grid grid-cols-[1fr_60px_60px_70px] items-center gap-2">
                                        <x-text-input
                                            :id="'size_name_'.$size['id']"
                                            :name="'sizes['.$index.'][name]'"
                                            type="text"
                                            maxlength="25"
                                            class="block w-full !min-h-0 h-9 !py-0 px-2 text-sm transition-colors"
                                            x-bind:class="rowEnabled ? '' : '!bg-gray-100 text-gray-400 cursor-not-allowed'"
                                            value="{{ $size['name'] }}"
                                            :placeholder="($size['sort_order'] / 10).' - Nome'"
                                            x-bind:readonly="!rowEnabled"
                                            required
                                        />

                                        <x-text-input
                                            :id="'size_slice_count_'.$size['id']"
                                            :name="'sizes['.$index.'][slice_count]'"
                                            type="number"
                                            min="1"
                                            max="99"
                                            step="1"
                                            inputmode="numeric"
                                            class="block w-full !min-h-0 h-9 !py-0 px-2 text-center text-sm transition-colors"
                                            x-bind:class="rowEnabled ? '' : '!bg-gray-100 text-gray-400 cursor-not-allowed'"
                                            value="{{ $size['slice_count'] }}"
                                            x-bind:readonly="!rowEnabled"
                                            required
                                        />

                                        <x-text-input
                                            :id="'size_flavors_allowed_'.$size['id']"
                                            :name="'sizes['.$index.'][flavors_allowed]'"
                                            type="number"
                                            min="1"
                                            max="10"
                                            step="1"
                                            inputmode="numeric"
                                            class="block w-full !min-h-0 h-9 !py-0 px-2 text-center text-sm transition-colors"
                                            x-bind:class="rowEnabled ? '' : '!bg-gray-100 text-gray-400 cursor-not-allowed'"
                                            value="{{ $size['flavors_allowed'] }}"
                                            x-bind:readonly="!rowEnabled"
                                            required
                                        />

                                        <div class="flex items-center justify-center">
                                            <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs text-gray-700">
                                                <input type="checkbox" class="rounded border-gray-300" x-bind:checked="rowEnabled" @change="rowEnabled = $el.checked">
                                                Usar
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-md border border-dashed border-amber-300 px-3 py-3 text-sm text-amber-900">
                                    Nenhum tamanho fixo de pizza foi encontrado para esta unidade.
                                </div>
                            @endforelse
                        </div>{{-- space-y-1.5 --}}


                    </form>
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
