<x-app-layout>
@php
    $pbData = $pizzaBuilderData ?? ['templates' => [], 'products' => [], 'pizzaClassId' => null, 'additionals' => []];
@endphp

<div
    class="min-h-screen bg-gradient-to-br from-red-950 via-red-900 to-orange-800"
    x-data="pizzaBuilder({
        templates: {{ json_encode($pbData['templates'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }},
        products:  {{ json_encode($pbData['products'],  JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }},
        additionals: {{ json_encode($pbData['additionals'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }},
        cartAddUrl: '{{ route('pizza-builder.cart.add') }}',
        cartUrl: '{{ route('cart.index') }}',
        redirectToCartOnSuccess: true
    })">

    <div class="max-w-3xl mx-auto px-4 py-6 text-white">
        <div class="mb-5 flex items-center justify-between">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-white/70 hover:text-white transition">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd" /></svg>
                Voltar para vitrine
            </a>
            <a href="{{ route('cart.index') }}" class="rounded-xl bg-white/15 px-3 py-1.5 text-xs font-bold text-white hover:bg-white/25 transition">Ver carrinho</a>
        </div>

        <div x-show="!selectedTemplate">
            <h1 class="text-2xl font-extrabold text-white mb-1">🍕 Monte sua pizza</h1>
            <p class="text-sm text-white/70 mb-5">Escolha o tamanho para começar</p>

            <template x-if="templates.length === 0">
                <p class="text-white/60 text-sm">Nenhum tamanho disponível no momento.</p>
            </template>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <template x-for="tmpl in templates" :key="tmpl.id">
                    <button
                        type="button"
                        @click="selectTemplate(tmpl)"
                        class="flex flex-col items-center gap-1 rounded-2xl border-2 border-white/20 bg-white/10 px-4 py-5 text-white hover:border-yellow-400 hover:bg-white/20 transition">
                        <span class="text-3xl">🍕</span>
                        <span class="text-sm font-extrabold" x-text="tmpl.name"></span>
                        <span class="rounded-full bg-yellow-400/20 px-2 py-0.5 text-[11px] font-bold text-yellow-300" x-text="tmpl.flavors_allowed + (tmpl.flavors_allowed === 1 ? ' sabor' : ' sabores')"></span>
                        <span class="text-[10px] text-white/50" x-text="tmpl.diameter_cm + ' cm'"></span>
                    </button>
                </template>
            </div>
        </div>

        <div x-show="selectedTemplate">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-xl font-extrabold text-white" x-text="'Monte sua pizza: ' + selectedTemplate?.name"></h2>
                    <p class="text-xs text-white/60">Toque em cada fatia para escolher o sabor</p>
                </div>
                <button type="button" @click="resetTemplate()" class="text-xs text-white/60 hover:text-white underline">Trocar tamanho</button>
            </div>

            <div class="flex justify-center mb-5">
                <div class="relative w-[260px] h-[260px]">
                    <svg viewBox="0 0 200 200" class="relative h-full w-full drop-shadow-2xl" aria-label="Pizza">
                        <defs>
                            <pattern id="pizzaTexture" patternUnits="userSpaceOnUse" width="200" height="200">
                                <image
                                    href="https://suriani.com.br/image/cache/catalog/Imagens%20do%20site/000065[1]-550x550h.jpg"
                                    x="0"
                                    y="0"
                                    width="200"
                                    height="200"
                                    preserveAspectRatio="xMidYMid slice"
                                />
                            </pattern>
                        </defs>

                        <template x-for="(slice, index) in pizzaSlices" :key="index">
                            <g>
                                <path
                                    :d="slicePath(index)"
                                    fill="url(#pizzaTexture)"
                                    :opacity="sliceTextureOpacity(index)"
                                    :style="sliceStyle(index)"
                                    pointer-events="none"
                                />

                                <path
                                    :d="slicePath(index)"
                                    :fill="sliceOverlayFill(index)"
                                    :stroke="sliceStroke(index)"
                                    :stroke-width="sliceStrokeWidth(index)"
                                    :class="sliceClass(index)"
                                    :style="sliceStyle(index)"
                                    @click="openFlavorPicker(index)"
                                />

                                <text
                                    :x="sliceLabelPos(index).x"
                                    :y="sliceLabelPos(index).y"
                                    text-anchor="middle"
                                    dominant-baseline="middle"
                                    class="fill-white text-[10px] font-bold pointer-events-none"
                                    x-text="sliceLabel(slice.productName) || '+'"></text>
                            </g>
                        </template>

                        <circle cx="100" cy="100" r="22" fill="#7c2d12" stroke="#fff" stroke-width="2" />
                        <text x="100" y="100" text-anchor="middle" dominant-baseline="middle" fill="white" font-size="9" font-weight="bold">PIZZA</text>
                    </svg>
                </div>
            </div>

            <div class="space-y-2 mb-5">
                <template x-for="(slice, index) in pizzaSlices" :key="index">
                    <button
                        type="button"
                        @click="openFlavorPicker(index)"
                        class="w-full flex items-center gap-3 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-left hover:bg-white/20 transition">
                        <span
                            class="h-4 w-4 rounded-full flex-shrink-0 border-2 border-white/40"
                            :style="'background:' + (slice.productId ? sliceColor(index) : 'transparent')"
                        ></span>
                        <span class="flex-1 text-sm font-semibold text-white" x-text="slice.productId ? slice.productName : 'Fatia ' + (index+1) + ' — toque para escolher'"></span>
                        <span class="text-xs text-white/60" x-text="slice.productId ? formatSlicePrice(slice.fullPrice) : ''"></span>
                        <svg class="h-4 w-4 text-white/40 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                    </button>
                </template>
            </div>

            <div x-show="allSlicesFilled" class="rounded-2xl bg-white/10 border border-white/20 px-4 py-4">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-bold text-white">Total estimado</span>
                    <span class="text-xl font-extrabold text-yellow-300" x-text="formatCurrency(totalPizzaPrice)"></span>
                </div>
                <button
                    type="button"
                    @click="openAdditionalModal()"
                    class="w-full rounded-xl bg-yellow-400 py-3 text-sm font-extrabold text-gray-900 hover:bg-yellow-300 active:scale-95 transition">
                    Escolher adicional e confirmar 🛒
                </button>
            </div>
        </div>
    </div>

    <div x-show="flavorPickerOpen" x-cloak class="fixed inset-0 z-[70]" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-gray-950/70" @click="closeFlavorPicker()"></div>
        <div class="relative mx-auto mt-16 max-w-sm rounded-[24px] bg-white shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                <h3 class="text-[15px] font-extrabold text-gray-900" x-text="'Escolha o sabor — Fatia ' + (slotBeingSelected + 1)"></h3>
                <button type="button" @click="closeFlavorPicker()" class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
            <div class="max-h-[60vh] overflow-y-auto divide-y divide-gray-100">
                <template x-for="product in products" :key="product.id">
                    <button
                        type="button"
                        @click="selectFlavor(product)"
                        class="w-full flex items-center gap-3 px-4 py-3 hover:bg-red-50 transition text-left">
                        <img :src="product.image || 'https://picsum.photos/seed/pizza/80/80'" class="h-10 w-10 rounded-lg object-cover flex-shrink-0" alt="">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 truncate" x-text="product.name"></p>
                            <p class="text-xs text-gray-500" x-text="formatFlavorPrice(product)"></p>
                        </div>
                        <svg class="h-4 w-4 text-gray-300 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                    </button>
                </template>
            </div>
        </div>
    </div>

    <div x-show="additionalModalOpen" x-cloak class="fixed inset-0 z-[70]" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-gray-950/60" @click="closeAdditionalModal()"></div>
        <div class="relative flex min-h-full items-end justify-center p-4 sm:items-center">
            <div class="w-full max-w-sm overflow-hidden rounded-[24px] bg-white shadow-2xl">
                <div class="flex items-start gap-3 border-b border-gray-100 px-4 py-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-red-50 text-2xl flex-shrink-0">🍕</div>
                    <div class="min-w-0 flex-1 pt-0.5">
                        <h3 class="text-[15px] font-extrabold leading-tight text-gray-900" x-text="selectedTemplate?.name"></h3>
                        <p class="mt-0.5 text-[11px] text-gray-500" x-text="pizzaSlices.map(s => s.productName).join(' + ')"></p>
                    </div>
                    <button type="button" @click="closeAdditionalModal()" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    </button>
                </div>

                <div class="max-h-[60vh] overflow-y-auto px-4 py-3 space-y-3">
                    <section class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h4 class="text-[13px] font-extrabold text-gray-900">Adicional</h4>
                            <span class="text-[10px] text-gray-400 font-semibold">Opcional</span>
                        </div>

                        <label class="flex items-center gap-3 rounded-xl border px-3 py-2.5 cursor-pointer transition"
                            :class="selectedAdditional.id === 'none' ? 'border-orange-400 bg-orange-50' : 'border-gray-100 bg-gray-50'">
                            <input type="radio" class="sr-only" :checked="selectedAdditional.id === 'none'" @change="selectedAdditional = {id:'none',name:'',price:0}">
                            <span class="text-sm font-semibold text-gray-700">Sem adicional</span>
                            <span class="ml-auto text-sm font-bold text-gray-400">R$ 0,00</span>
                        </label>

                        <template x-for="add in additionals" :key="add.id">
                            <label class="flex items-center gap-3 rounded-xl border px-3 py-2.5 cursor-pointer transition"
                                :class="selectedAdditional.id === add.id ? 'border-orange-400 bg-orange-50' : 'border-gray-100 bg-gray-50'">
                                <input type="radio" class="sr-only" :checked="selectedAdditional.id === add.id" @change="selectedAdditional = {id: add.id, name: add.name, price: add.price}">
                                <span class="flex-1 text-sm font-semibold text-gray-700" x-text="add.name"></span>
                                <span class="text-sm font-bold text-orange-600" x-text="'+ ' + formatCurrency(add.price)"></span>
                            </label>
                        </template>
                    </section>

                    <div class="border-t border-dashed border-gray-200 pt-3">
                        <div class="flex items-center justify-between">
                            <strong class="text-lg font-black text-gray-900">Total</strong>
                            <strong class="text-xl font-black text-orange-600" x-text="formatCurrency(totalFinalPrice)"></strong>
                        </div>
                        <p class="mt-1 text-[11px] text-gray-500" x-text="pizzaSlices.map(s=>s.productName).join(' + ') + (selectedAdditional.name ? ' • ' + selectedAdditional.name : '')"></p>
                    </div>
                </div>

                <div class="flex gap-2 border-t border-gray-100 px-4 py-3">
                    <button type="button" @click="closeAdditionalModal()" class="inline-flex items-center justify-center rounded-2xl border border-gray-200 px-4 py-3 text-sm font-bold text-gray-700 hover:bg-gray-50">
                        Fechar
                    </button>
                    <button
                        type="button"
                        @click="addToCart()"
                        :disabled="isSubmitting"
                        class="inline-flex flex-1 items-center justify-center rounded-2xl bg-orange-500 px-4 py-3 text-sm font-extrabold text-white shadow-lg shadow-orange-500/20 hover:bg-orange-600 disabled:cursor-not-allowed disabled:bg-orange-300 transition">
                        <span x-show="!isSubmitting">Adicionar ao carrinho 🛒</span>
                        <span x-show="isSubmitting">Adicionando...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
</x-app-layout>
