<div id="pizza_sizes_box" class="md:col-span-2 hidden rounded-lg border border-amber-200 bg-amber-50 p-3">
    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-sm font-medium text-amber-900">Tamanhos da pizza</p>
            <p class="mt-0.5 text-xs text-amber-800">Componente unico para cadastro e reutilizacao de tamanhos entre pizzas.</p>
        </div>
        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-medium text-amber-900" x-text="`${pizzaSizes.length} tamanho(s)`"></span>
    </div>

    <div class="mt-3 rounded-lg border border-amber-100 bg-white/70 p-3">
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
            <div>
                <x-input-label value="Biblioteca de tamanhos" />
                <select
                    x-model="selectedPizzaSizeTemplate"
                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                    :disabled="availablePizzaSizes.length === 0"
                >
                    <option value="">Selecione um tamanho ja cadastrado</option>
                    <template x-for="(size, index) in availablePizzaSizes" :key="`pizza-template-${index}`">
                        <option :value="String(index)" x-text="`${size.name} - ${pizzaSizeSummary(size)} - R$ ${size.price}`"></option>
                    </template>
                </select>
                <p class="mt-1 text-xs text-amber-800" x-show="availablePizzaSizes.length === 0">Nenhum tamanho salvo ainda. Cadastre o primeiro abaixo.</p>
            </div>

            <div>
                <button
                    type="button"
                    class="inline-flex h-10 w-full items-center justify-center rounded-md border border-amber-300 bg-white px-4 text-sm font-semibold text-amber-900 hover:bg-amber-100 lg:w-auto"
                    @click="addPizzaSizeFromLibrary()"
                    :disabled="selectedPizzaSizeTemplate === ''"
                >
                    Usar tamanho
                </button>
            </div>
        </div>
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
            <x-input-label value="Preco (R$)" />
            <x-text-input x-model="pizzaSizeDraft.price" type="number" min="0" step="0.01" inputmode="decimal" class="mt-1 block w-full" placeholder="39.90" />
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
            <span class="text-xs text-amber-800">Este componente e compartilhado por criar e editar produto.</span>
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
                        <p class="mt-1 text-sm font-medium text-amber-900" x-text="`R$ ${size.price || '0.00'}`"></p>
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
            <input type="hidden" :name="`sizes[${index}][price]`" :value="size.price">
        </div>
    </template>
</div>
