<form
    id="product-additionals-form"
    data-submission-form="additionals"
    method="POST"
    action="{{ route('adm.produtos.additionals.store', absolute: false) }}"
    class="space-y-5 overflow-x-hidden"
>
    @csrf

    <section class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm sm:rounded-lg">
        <button
            type="button"
            class="flex w-full items-start justify-between gap-4 px-4 py-5 text-left sm:px-5"
            @click="setActiveCard('extras')"
        >
            <div>
                <p class="text-base font-semibold text-gray-900">Adicionais</p>
                <p class="mt-1 text-sm text-gray-500">Cadastre adicionais por categoria. Este card começa fechado.</p>
            </div>

            <div class="mt-1 flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 text-gray-500 transition"
                 :class="activeCard === 'extras' ? 'rotate-180 border-gray-900 text-gray-900' : ''">
                <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.512a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                </svg>
            </div>
        </button>

        <div x-show="activeCard === 'extras'" x-transition.opacity.duration.150ms class="border-t border-gray-100 px-4 py-5 sm:px-5 sm:py-6">
            <div class="space-y-5 min-w-0">
                <div class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-[220px_minmax(0,1fr)] xl:items-center">
                    <div class="min-w-0">
                        <x-input-label for="extra_category_select" value="Classe" />
                        <select
                            id="extra_category_select"
                            x-model="extraCategory"
                            @change="setExtraCategory($event.target.value)"
                            class="mt-1 block h-10 w-full rounded-md border-gray-300 py-1.5 text-sm focus:border-gray-400 focus:ring-0"
                            x-bind:disabled="categoryOptions.length === 0"
                        >
                            <option value="">Selecione a classe:</option>
                            <template x-for="option in categoryOptions" :key="option.value">
                                <option x-bind:value="option.value" x-text="option.label"></option>
                            </template>
                        </select>

                        <x-input-label for="extra_subclass_select" value="Subclasse" class="mt-4" />
                        <select
                            id="extra_subclass_select"
                            x-model="extraSubclass"
                            class="mt-1 block h-10 w-full rounded-md border-gray-300 py-1.5 text-sm focus:border-gray-400 focus:ring-0"
                            x-bind:disabled="filteredSubclassOptions.length === 0"
                        >
                            <option value="">Selecione a subclasse:</option>
                            <template x-for="option in filteredSubclassOptions" :key="option.value">
                                <option x-bind:value="option.value" x-text="option.label"></option>
                            </template>
                        </select>
                    </div>

                    <div class="min-w-0">
                        <x-input-label for="extra_name_input" value="Adicionar item" />
                        <div class="mt-1.5 flex min-w-0 flex-wrap items-center gap-3 sm:flex-nowrap">
                            <span class="shrink-0 text-sm text-gray-600">Nome:</span>
                            <x-text-input
                                id="extra_name_input"
                                type="text"
                                maxlength="20"
                                class="block h-10 min-w-0 max-w-full flex-1 py-1.5 text-sm"
                                placeholder="Nome"
                                x-model="extraDraft.name"
                            />

                            <span class="shrink-0 text-sm text-gray-600">Valor:</span>
                            <x-text-input
                                id="extra_price_input"
                                type="number"
                                min="0"
                                max="999"
                                step="0.01"
                                inputmode="decimal"
                                class="block h-10 w-28 max-w-full py-1.5 text-sm"
                                placeholder="999,00"
                                x-model="extraDraft.price"
                            />

                            <button
                                type="button"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-gray-300 bg-white text-lg font-semibold text-gray-900 hover:bg-gray-50"
                                @click="addExtra()"
                                aria-label="Adicionar adicional"
                            >
                                +
                            </button>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-gray-50 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="min-w-0 text-sm font-semibold text-gray-900">
                                Lista: <span x-text="subclassLabel(extraSubclass)"></span>
                        </p>
                            <span class="text-xs text-gray-500" x-text="extraSubclass && extras[extraSubclass] ? `${extras[extraSubclass].length} item(ns)` : '0 item(ns)'"></span>
                    </div>

                    <ol class="mt-3.5 space-y-3 text-sm text-gray-700">
                        <template x-if="!extraCategory">
                            <li class="rounded-md border border-dashed border-gray-300 px-3 py-2 text-gray-500">
                                Selecione uma classe para visualizar as subclasses.
                            </li>
                        </template>

                        <template x-if="extraCategory && !extraSubclass">
                            <li class="rounded-md border border-dashed border-gray-300 px-3 py-2 text-gray-500">
                                Selecione uma subclasse para visualizar os adicionais.
                            </li>
                        </template>

                        <template x-if="extraSubclass && extras[extraSubclass] && extras[extraSubclass].length === 0">
                            <li class="rounded-md border border-dashed border-gray-300 px-3 py-2 text-gray-500">
                                Nenhum adicional cadastrado nesta subclasse.
                            </li>
                        </template>

                        <template x-for="(item, index) in (extraSubclass && extras[extraSubclass] ? extras[extraSubclass] : [])" :key="`${extraSubclass}-${index}`">
                            <li class="flex items-center justify-between gap-3 rounded-md border border-gray-200 bg-white px-3 py-2.5">
                                <div class="min-w-0 break-words">
                                    <span class="font-medium break-words" x-text="`${index + 1}. ${item.name || 'Sem nome'}`"></span>
                                    <span class="ml-2 text-gray-500" x-text="item.price ? `R$ ${item.price}` : 'Sem valor'"></span>
                                </div>

                                <button
                                    type="button"
                                    class="inline-flex h-8 shrink-0 items-center justify-center rounded-md border border-gray-300 px-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
                                    @click="removeExtra(extraSubclass, index)"
                                >
                                    Remover
                                </button>
                            </li>
                        </template>
                    </ol>
                </div>

                <template x-for="subclass in Object.keys(extras)" :key="`${subclass}-hidden`">
                    <div>
                        <input type="hidden" name="extra_subclass_ids[]" x-bind:value="subclass">
                        <template x-for="(item, index) in extras[subclass]" :key="`${subclass}-input-${index}`">
                            <div>
                                <input type="hidden" x-bind:name="`extras[${subclass}][${index}][name]`" x-bind:value="item.name">
                                <input type="hidden" x-bind:name="`extras[${subclass}][${index}][price]`" x-bind:value="item.price">
                            </div>
                        </template>
                    </div>
                </template>

                <div class="flex flex-col gap-2 xs:flex-row xs:items-center">
                    <x-primary-button class="w-full justify-center px-2 py-1.5 text-xs xs:w-auto">Salvar adicionais</x-primary-button>
                </div>
            </div>
        </div>
    </section>
</form>
