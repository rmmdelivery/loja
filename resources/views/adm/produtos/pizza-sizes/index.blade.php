<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Tamanhos de pizza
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
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6">
            <div
                x-data="{
                    pizzaSizes: [],
                    pizzaSizeDraft: {
                        name: '',
                        slice_count: '',
                        diameter_cm: '',
                        flavors_allowed: '',
                    },
                    pizzaSizeError: '',
                    addPizzaSize() {
                        const size = {
                            name: this.pizzaSizeDraft.name.trim(),
                            slice_count: String(this.pizzaSizeDraft.slice_count || '').trim(),
                            diameter_cm: String(this.pizzaSizeDraft.diameter_cm || '').trim(),
                            flavors_allowed: String(this.pizzaSizeDraft.flavors_allowed || '').trim(),
                        };

                        if (Object.values(size).every((value) => value === '')) {
                            this.pizzaSizeError = '';
                            return;
                        }

                        if (Object.values(size).some((value) => value === '')) {
                            this.pizzaSizeError = 'Preencha nome, fatias, centimetros, sabores e preco antes de adicionar.';
                            return;
                        }

                        this.pizzaSizes.push(size);
                        this.pizzaSizeDraft = {
                            name: '',
                            slice_count: '',
                            diameter_cm: '',
                            flavors_allowed: '',
                        };
                        this.pizzaSizeError = '';
                    },
                    removePizzaSize(index) {
                        this.pizzaSizes.splice(index, 1);
                    },
                    pizzaSizeSummary(size) {
                        return [
                            size.slice_count ? `${size.slice_count} fatias` : '',
                            size.diameter_cm ? `${size.diameter_cm} cm` : '',
                            size.flavors_allowed ? `${size.flavors_allowed} sabores` : '',
                        ].filter(Boolean).join(' • ');
                    }
                }"
                class="space-y-4"
            >
                <form method="POST" action="{{ route('adm.produtos.pizza-sizes.store', absolute: false) }}" class="space-y-4">
                    @csrf

                    <div id="pizza_sizes_box" class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-sm font-medium text-amber-900">Tamanhos da pizza</p>
                                <p class="mt-0.5 text-xs text-amber-800">Cadastre cada tamanho como ele e produzido: nome, fatias, centimetros, sabores e preco.</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-medium text-amber-900" x-text="`${pizzaSizes.length} tamanho(s)`"></span>
                        </div>

                        <div class="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1.2fr)_repeat(4,minmax(0,0.8fr))_auto] lg:items-end">
                            <div>
                                <x-input-label value="Nome" />
                                <x-text-input x-model="pizzaSizeDraft.name" type="text" class="mt-1 block w-full" placeholder="Ex.: Pequena" />
                            </div>

                            <div>
                                <x-input-label value="Fatias" />
                                <x-text-input x-model="pizzaSizeDraft.slice_count" type="number" min="1" step="1" inputmode="numeric" class="mt-1 block w-full" placeholder="4" />
                            </div>

                            <div>
                                <x-input-label value="Centimetros" />
                                <x-text-input x-model="pizzaSizeDraft.diameter_cm" type="number" min="1" step="0.01" inputmode="decimal" class="mt-1 block w-full" placeholder="25" />
                            </div>

                            <div>
                                <x-input-label value="Sabores" />
                                <x-text-input x-model="pizzaSizeDraft.flavors_allowed" type="number" min="1" step="1" inputmode="numeric" class="mt-1 block w-full" placeholder="2" />
                            </div>

                            <div>
                                <button type="button" class="inline-flex h-10 w-full items-center justify-center rounded-md border border-amber-300 bg-white px-4 text-sm font-semibold text-amber-900 hover:bg-amber-100 lg:w-auto" @click="addPizzaSize()">
                                    +
                                </button>
                            </div>
                        </div>

                        <p x-show="pizzaSizeError !== ''" x-text="pizzaSizeError" class="mt-2 text-xs font-medium text-red-700"></p>
                        <x-input-error :messages="$errors->get('sizes')" class="mt-2" />

                        <div class="mt-4 rounded-lg border border-amber-100 bg-white/70 p-3">
                            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-sm font-semibold text-amber-950">Lista de tamanhos</p>
                                <span class="text-xs text-amber-800">Essas configuracoes aparecem na selecao de preco da vitrine.</span>
                            </div>

                            <ol class="mt-3 space-y-2 text-sm text-gray-700">
                                <template x-if="pizzaSizes.length === 0">
                                    <li class="rounded-md border border-dashed border-amber-200 px-3 py-2 text-amber-800">
                                        Nenhum tamanho cadastrado ainda.
                                    </li>
                                </template>

                                <template x-for="(size, index) in pizzaSizes" :key="`pizza-size-${index}`">
                                    <li class="flex flex-col gap-3 rounded-md border border-amber-100 bg-white px-3 py-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-900" x-text="size.name || 'Sem nome'"></p>
                                            <p class="text-xs text-gray-500" x-text="pizzaSizeSummary(size)"></p>
                                        </div>

                                        <button
                                            type="button"
                                            class="inline-flex h-9 items-center justify-center rounded-md border border-gray-300 px-3 text-sm font-medium text-gray-700 hover:bg-gray-50"
                                            @click="removePizzaSize(index)"
                                        >
                                            Remover
                                        </button>
                                    </li>
                                </template>
                            </ol>
                        </div>

                        <template x-for="(size, index) in pizzaSizes" :key="`pizza-size-hidden-${index}`">
                            <div>
                                <input type="hidden" :name="`sizes[${index}][name]`" :value="size.name">
                                <input type="hidden" :name="`sizes[${index}][slice_count]`" :value="size.slice_count">
                                <input type="hidden" :name="`sizes[${index}][diameter_cm]`" :value="size.diameter_cm">
                                <input type="hidden" :name="`sizes[${index}][flavors_allowed]`" :value="size.flavors_allowed">
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-col gap-2 xs:flex-row xs:items-center">
                        <button type="submit" class="w-full justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 inline-flex xs:w-auto">
                            Salvar tamanhos
                        </button>
                        <a href="{{ route('adm.produtos.index', absolute: false) }}"
                           class="inline-flex w-full justify-center rounded-md border px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 xs:w-auto">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
