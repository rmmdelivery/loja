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
                            <button type="submit" class="inline-flex h-8 flex-1 items-center justify-center rounded border border-amber-300 bg-amber-50 px-2.5 text-xs font-medium text-amber-900 hover:bg-amber-100 sm:flex-none sm:w-auto">
                                Filtrar
                            </button>
                            <a href="{{ route('adm.produtos.index', absolute: false) }}" class="inline-flex h-8 flex-1 items-center justify-center rounded border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-700 hover:bg-gray-50 sm:flex-none sm:w-auto">
                                Voltar aos produtos
                            </a>
                        </div>
                    </div>
                </div>
            </form>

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
                            <p class="mt-0.5 text-xs text-amber-800">
                                {{ $isPizzaClass ? '"Usar" define se o tamanho fica disponível.' : 'Classes não-pizza usam a grade fixa Normal, Pequena, Media, Grande e Big.' }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <span x-show="saved" x-transition class="text-sm text-green-700">Salvo com sucesso.</span>
                            <span x-show="errorMsg" x-transition class="text-sm text-red-600" x-text="errorMsg"></span>
                            <button type="button" @click="save()" :disabled="saving" class="inline-flex h-9 items-center justify-center rounded-md bg-green-600 px-4 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-60">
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
                        @if ($isPizzaClass)
                            <div class="mb-1 grid grid-cols-[1fr_60px_60px_70px] gap-2 px-2">
                                <span class="text-xs font-medium text-amber-800">Nome</span>
                                <span class="text-center text-xs font-medium text-amber-800">Fatias</span>
                                <span class="text-center text-xs font-medium text-amber-800">Sabores</span>
                                <span class="text-center text-xs font-medium text-amber-800">Usar?</span>
                            </div>
                        @else
                            <div class="mb-1 grid grid-cols-[1fr_70px] gap-2 px-2">
                                <span class="text-xs font-medium text-amber-800">Nome</span>
                                <span class="text-center text-xs font-medium text-amber-800">Usar?</span>
                            </div>
                        @endif

                        <div class="space-y-1.5">
                            @forelse ($sizes as $index => $size)
                                <div
                                    class="rounded border border-amber-100 bg-white px-2 py-1"
                                    x-data="{ rowEnabled: {{ ($size['active'] ?? true) ? 'true' : 'false' }} }"
                                >
                                    <input type="hidden" name="sizes[{{ $index }}][id]" value="{{ $size['id'] }}">
                                    <input type="hidden" name="sizes[{{ $index }}][use_class]" x-ref="useClass{{ $size['id'] }}" value="{{ ($size['active'] ?? true) ? '1' : '0' }}" x-effect="$refs.useClass{{ $size['id'] }}.value = rowEnabled ? 1 : 0">
                                    @unless ($isPizzaClass)
                                        <input type="hidden" name="sizes[{{ $index }}][slice_count]" value="">
                                        <input type="hidden" name="sizes[{{ $index }}][flavors_allowed]" value="">
                                    @endunless

                                    @if ($isPizzaClass)
                                        <div class="grid grid-cols-[1fr_60px_60px_70px] items-center gap-2">
                                    @else
                                        <div class="grid grid-cols-[1fr_70px] items-center gap-2">
                                    @endif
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

                                        @if ($isPizzaClass)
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
                                        @endif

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
                                    Nenhum tamanho fixo foi encontrado para esta unidade.
                                </div>
                            @endforelse
                        </div>{{-- space-y-1.5 --}}


                    </form>
            </div>
        </div>
    </div>
</x-app-layout>
