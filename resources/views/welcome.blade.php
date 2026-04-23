<x-app-layout>

@php
    $pbData = $pizzaBuilderData ?? ['templates' => [], 'products' => [], 'pizzaClassId' => null, 'additionals' => []];
@endphp
<div
    data-welcome-page
    data-cart-add-url-template="{{ route('cart.add', ['produto' => '__ID__']) }}"
    data-cart-update-url-template="{{ route('cart.update', ['produto' => '__ID__']) }}"
    data-cart-remove-url-template="{{ route('cart.remove', ['produto' => '__ID__']) }}"
    data-cart-state='{{ json_encode($welcomeCart ?? ['items' => [], 'subtotal' => 0, 'count' => 0], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}'
    x-data="pizzaBuilder({
        templates: {{ json_encode($pbData['templates'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }},
        products:  {{ json_encode($pbData['products'],  JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }},
        additionals: {{ json_encode($pbData['additionals'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }},
        cartAddUrl: '{{ route('pizza-builder.cart.add') }}'
    })">
{{-- HERO MOTOR DE VENDAS --}}
<section x-show="!builderOpen" x-cloak class="relative isolate overflow-hidden bg-gradient-to-br from-red-950 via-red-900 to-orange-800 text-white">
    <div class="pointer-events-none absolute -top-40 -right-40 h-[500px] w-[500px] rounded-full bg-orange-500/20 blur-3xl -z-10"></div>
    <div class="pointer-events-none absolute -bottom-20 -left-20 h-72 w-72 rounded-full bg-red-400/10 blur-2xl -z-10"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-12 lg:py-14">
        <div class="flex flex-col lg:flex-row lg:items-center gap-5 lg:gap-12">
            <div class="flex-1 min-w-0 order-1">
                <div class="flex flex-col items-start gap-1 text-xs font-semibold uppercase tracking-widest text-yellow-300">
                    <span class="flex items-center gap-1">🔥 Promoção do dia</span>
                    <span class="flex items-center gap-1 text-yellow-300/65">⭐ Mais pedida hoje</span>
                </div>

                <h1 class="mt-3 flex flex-wrap items-end gap-2 text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight tracking-tight">
                    <span>{{ $promoProduct?->name ?? 'Pizza especial do dia' }}</span>
                    @if(!empty($promoProductPriceSlug))
                        <span class="mb-1 rounded-full bg-white/10 px-2 py-0.5 text-[10px] sm:text-xs font-semibold uppercase tracking-wide text-white/70">
                            {{ $promoProductPriceSlug }}
                        </span>
                    @endif
                </h1>

                <p class="mt-2 max-w-md text-sm sm:text-base text-white/75 leading-relaxed">
                    {{ $promotion?->description ?? 'Pizza quentinha saindo do forno com bebida gelada.' }}
                </p>

                <div class="mt-4 flex items-end justify-center gap-3 sm:gap-4 lg:hidden">
                    <div class="relative z-10">
                        <div class="rounded-2xl overflow-hidden shadow-2xl ring-1 ring-white/10 w-[210px] sm:w-[280px]">
                            <img
                                src="{{ $promoProduct?->cover_url ?? 'https://picsum.photos/seed/pizza/680/500' }}"
                                class="w-full h-40 sm:h-56 object-cover"
                                alt="{{ $promoProduct?->name ?? 'Pizza destaque' }}"
                                loading="eager"
                                fetchpriority="high"
                            >
                        </div>
                    </div>

                    @if($promoBeverage)
                        <div class="relative z-20 flex-shrink-0">
                            <div class="rounded-2xl overflow-hidden shadow-xl ring-2 ring-white/20 bg-white w-[84px] sm:w-[104px]">
                                <img
                                    src="{{ $promoBeverage->cover_url }}"
                                    class="w-full h-24 sm:h-34 object-cover"
                                    alt="{{ $promoBeverage->name }}"
                                    loading="eager"
                                >
                                <div class="bg-white px-2 py-1.5 text-center">
                                    <p class="text-[11px] font-bold text-gray-900 truncate">{{ $promoBeverage->name }}</p>
                                    <p class="text-[10px] text-gray-500">{{ $promoBeverage->volume_ml }}ml</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                @if($promotion?->combo_price)
                    <div class="mt-4 flex flex-wrap items-baseline gap-3">
                        @if($promotion?->combo_compare_price)
                            <span class="text-base text-white/50 line-through">
                                R$ {{ number_format($promotion->combo_compare_price, 2, ',', '.') }}
                            </span>
                            <span class="rounded-full bg-emerald-400/20 border border-emerald-400/40 px-2 py-0.5 text-xs font-bold text-emerald-300 uppercase">
                                Economize R$ {{ number_format($promotion->combo_compare_price - $promotion->combo_price, 2, ',', '.') }}
                            </span>
                        @endif
                    </div>
                    <div class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight">
                        R$ {{ number_format($promotion->combo_price, 2, ',', '.') }}
                    </div>
                @endif

                <div class="mt-4 sm:mt-6 flex flex-wrap items-center gap-3">
                    @if($promoProduct && $promoBeverage && $promotion?->combo_price)
                        <form method="POST" action="{{ route('cart.add-promotion-combo') }}">
                            @csrf
                            <button class="inline-flex items-center gap-2 rounded-xl bg-yellow-400 px-6 py-3 text-base font-extrabold text-gray-900 shadow-lg shadow-yellow-500/30 transition hover:bg-yellow-300 hover:scale-105 active:scale-100">
                                Pedir combo agora
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 3a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 13.846 4.632 15 6.414 15H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 5H6.28l-.31-1.243A1 1 0 005 3H3z"/><circle cx="6.5" cy="16.5" r="1.5"/><circle cx="15.5" cy="16.5" r="1.5"/></svg>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="hidden lg:flex order-2 flex-shrink-0 items-end justify-center lg:justify-end gap-3 lg:gap-4">
                <div class="relative z-10">
                    <div class="rounded-2xl sm:rounded-3xl overflow-hidden shadow-2xl ring-1 ring-white/10 w-[220px] sm:w-[300px] lg:w-[340px]">
                        <img
                            src="{{ $promoProduct?->cover_url ?? 'https://picsum.photos/seed/pizza/680/500' }}"
                            class="w-full h-44 sm:h-60 lg:h-64 object-cover"
                            alt="{{ $promoProduct?->name ?? 'Pizza destaque' }}"
                            loading="eager"
                            fetchpriority="high"
                        >
                    </div>
                </div>

                @if($promoBeverage)
                    <div class="relative z-20 flex-shrink-0">
                        <div class="rounded-2xl overflow-hidden shadow-xl ring-2 ring-white/20 bg-white w-[90px] sm:w-[110px] lg:w-[120px]">
                            <img
                                src="{{ $promoBeverage->cover_url }}"
                                class="w-full h-28 sm:h-36 lg:h-40 object-cover"
                                alt="{{ $promoBeverage->name }}"
                                loading="eager"
                            >
                            <div class="bg-white px-2 py-1.5 text-center">
                                <p class="text-[11px] font-bold text-gray-900 truncate">{{ $promoBeverage->name }}</p>
                                <p class="text-[10px] text-gray-500">{{ $promoBeverage->volume_ml }}ml</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- PIZZA BUILDER --}}
<section x-show="builderOpen" x-cloak class="bg-gradient-to-br from-red-950 via-red-900 to-orange-800 text-white min-h-[400px]">
    <div class="max-w-3xl mx-auto px-4 py-6">

        {{-- Voltar --}}
        <button type="button" @click="closeBuilder()" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-white/70 hover:text-white transition">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd"/></svg>
            Voltar ao cardápio
        </button>

        {{-- PASSO 1: selecionar tamanho --}}
        <div x-show="!selectedTemplate">
            <h2 class="text-2xl font-extrabold text-white mb-1">🍕 Monte sua pizza</h2>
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

        {{-- PASSO 2: montar pizza --}}
        <div x-show="selectedTemplate">
            {{-- Header --}}
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-xl font-extrabold text-white" x-text="'Monte sua pizza: ' + selectedTemplate?.name"></h2>
                    <p class="text-xs text-white/60" x-text="'Toque em cada fatia para escolher o sabor'"></p>
                </div>
                <button type="button" @click="resetTemplate()" class="text-xs text-white/60 hover:text-white underline">Trocar tamanho</button>
            </div>

            {{-- Pizza SVG --}}
            <div class="flex justify-center mb-5">
                <svg viewBox="0 0 200 200" class="w-56 h-56 drop-shadow-xl" aria-label="Pizza">
                    <template x-for="(slice, index) in pizzaSlices" :key="index">
                        <g @click="openFlavorPicker(index)" class="cursor-pointer">
                            <path
                                :d="slicePath(index)"
                                :fill="slice.productId ? sliceColor(index) : '#ffffff22'"
                                stroke="#fff"
                                stroke-width="2"
                                class="hover:opacity-80 transition-opacity"
                            />
                            {{-- Ícone de + quando vazio --}}
                            <text
                                x-show="!slice.productId"
                                :x="sliceLabelPos(index).x"
                                :y="sliceLabelPos(index).y"
                                text-anchor="middle"
                                dominant-baseline="middle"
                                fill="white"
                                font-size="18"
                                pointer-events="none">+</text>
                            {{-- Letra inicial do sabor quando preenchido --}}
                            <text
                                x-show="slice.productId"
                                :x="sliceLabelPos(index).x"
                                :y="sliceLabelPos(index).y"
                                text-anchor="middle"
                                dominant-baseline="middle"
                                fill="white"
                                font-size="11"
                                font-weight="bold"
                                pointer-events="none"
                                :x-text="sliceLabel(slice.productName)"></text>
                        </g>
                    </template>
                    {{-- Círculo central --}}
                    <circle cx="100" cy="100" r="22" fill="#7c2d12" stroke="#fff" stroke-width="2" />
                    <text x="100" y="100" text-anchor="middle" dominant-baseline="middle" fill="white" font-size="9" font-weight="bold">PIZZA</text>
                </svg>
            </div>

            {{-- Lista de fatias --}}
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

            {{-- Resumo de preço e botão confirmar --}}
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
</section>

{{-- OVERLAY: Picker de sabor --}}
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

{{-- MODAL: Adicional + confirmação --}}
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
                {{-- Adicional --}}
                <section class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="text-[13px] font-extrabold text-gray-900">Adicional</h4>
                        <span class="text-[10px] text-gray-400 font-semibold">Opcional</span>
                    </div>

                    {{-- Opção: nenhum --}}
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

                {{-- Total --}}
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

{{-- MENU DE CATEGORIAS --}}
<section class="bg-white sticky top-0 z-40 border-b">
    <div class="max-w-3xl mx-auto px-4 py-3 overflow-x-auto">
        <div class="flex gap-2">

            @if(!empty($pbData['templates']))
            <button
                type="button"
                @click="openBuilder()"
                class="flex-shrink-0 inline-flex items-center gap-1 bg-red-700 text-white px-3 py-1 rounded-full text-sm font-bold hover:bg-red-800 transition">
                🍕 Montar pizza
            </button>
            @endif

            <button type="button" data-category-filter="all" class="categoria-btn bg-red-600 text-white px-3 py-1 rounded-full text-sm">
                Todos
            </button>

            @foreach($categorias as $cat)
                <button type="button" data-category-filter="{{ $cat->id }}"
                    class="categoria-btn bg-gray-100 px-3 py-1 rounded-full text-sm"
                    aria-pressed="false">
                    {{ $cat->name }}
                </button>
            @endforeach

            <button type="button" data-category-filter="bebidas"
                class="categoria-btn bg-gray-100 px-3 py-1 rounded-full text-sm"
                aria-pressed="false">
                Bebidas
            </button>

        </div>

        <div class="mt-3">
            <label for="menu-search" class="sr-only">Pesquisar no cardápio</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
                    </svg>
                </span>
                <input
                    id="menu-search"
                    type="search"
                    data-menu-search
                    class="block w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-10 pr-4 text-sm text-gray-900 placeholder:text-gray-400 focus:border-red-300 focus:bg-white focus:ring-0"
                    placeholder="Pesquisar produto ou bebida"
                    autocomplete="off"
                >
            </div>
        </div>
    </div>
</section>

{{-- PRODUTOS --}}
<section id="produtos" class="bg-white pb-28">
    <div class="max-w-3xl mx-auto px-4 py-6">

        <div class="mb-4">
            <h2 class="text-xl font-extrabold text-gray-900">
                Cardápio
            </h2>
            <p class="text-sm text-gray-500">
                Escolha seus itens e monte seu pedido
            </p>
        </div>

        @isset($feedSections)
            @if($feedSections->isNotEmpty())

                <div class="space-y-4" data-products-list>

                    @foreach($feedSections as $section)
                        <section
                            class="space-y-3"
                            data-product-section
                            data-category-id="{{ $section['category_id'] }}"
                        >
                            <div class="rounded-2xl border border-gray-100 bg-gray-50/80 px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-white px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.2em] text-gray-500 ring-1 ring-gray-200">
                                        {{ $section['category_name'] }}
                                    </span>
                                    <h3 class="text-sm font-extrabold text-gray-900 sm:text-base">
                                        {{ $section['subclass_name'] }}
                                    </h3>
                                </div>
                            </div>

                            <div class="space-y-4">
                                @foreach($section['items'] as $item)
                                    @if($section['kind'] === 'beverage')
                                        <article
                                            class="produto flex gap-3 bg-white rounded-xl border border-gray-100 p-3 shadow-sm hover:shadow-md transition"
                                            data-product-card
                                            data-category-id="bebidas"
                                            data-search-text="{{ trim(implode(' ', array_filter([$section['category_name'], $section['subclass_name'], $item->name, $item->brand, $item->package_type, $item->description]))) }}"
                                        >
                                            <img
                                                src="{{ $item->cover_url }}"
                                                alt="{{ $item->name }}"
                                                class="w-24 h-24 object-cover rounded-lg"
                                                loading="lazy"
                                            >

                                            <div class="flex-1 min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h3 class="text-sm font-bold text-gray-900 line-clamp-2">
                                                        {{ $item->name }}
                                                    </h3>
                                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-sky-700">
                                                        Bebida
                                                    </span>
                                                </div>

                                                <p class="mt-1 text-xs text-gray-500 line-clamp-2">
                                                    {{ $item->brand }}
                                                    @if($item->volume_ml)
                                                        • {{ $item->volume_ml }}ml
                                                    @endif
                                                    @if($item->package_type)
                                                        • {{ $item->package_type }}
                                                    @endif
                                                </p>

                                                @if($item->description)
                                                    <p class="text-xs text-gray-500 mt-1 line-clamp-2">
                                                        {{ $item->description }}
                                                    </p>
                                                @endif

                                                <div class="mt-2 flex items-center justify-between">
                                                    <span class="text-base font-extrabold text-gray-900">
                                                        R$ {{ number_format($item->price, 2, ',', '.') }}
                                                    </span>

                                                    <button type="button" data-add-to-cart
                                                        class="btn-add inline-flex min-h-12 min-w-32 items-center justify-center gap-2 bg-red-600 text-white text-sm font-bold px-5 py-3 rounded-lg hover:bg-red-700 active:scale-95 transition"
                                                        data-item-kind="beverage"
                                                        data-item-id="{{ $item->id }}"
                                                        data-quantity="0"
                                                        data-selected="false"
                                                        aria-pressed="false">
                                                        🛒 Levar +
                                                    </button>
                                                </div>
                                            </div>
                                        </article>
                                    @else
                                        @php
                                            $sizeOptions = $item->sizes
                                                ->map(static fn ($size): array => [
                                                    'id' => (int) $size->id,
                                                    'name' => $size->name,
                                                    'sliceCount' => $size->slice_count !== null ? (int) $size->slice_count : null,
                                                    'diameterCm' => $size->diameter_cm !== null ? (float) $size->diameter_cm : null,
                                                    'flavorsAllowed' => $size->flavors_allowed !== null ? (int) $size->flavors_allowed : null,
                                                    'price' => (float) $size->price,
                                                ])
                                                ->values()
                                                ->all();

                                            $defaultDisplayPrice = count($sizeOptions) > 0
                                                ? (float) collect($sizeOptions)->min('price')
                                                : (float) $item->price;

                                            $productConfig = [
                                                'id' => (int) $item->id,
                                                'name' => $item->name,
                                                'description' => $item->description,
                                                'image' => $item->cover_url ?? 'https://picsum.photos/200',
                                                'basePrice' => (float) $item->price,
                                                'defaultDisplayPrice' => $defaultDisplayPrice,
                                                'sizes' => $sizeOptions,
                                                'additionals' => $productAdditionalsByClass[(string) $item->catalog_class_id] ?? [],
                                            ];
                                        @endphp
                                        <article
                                            class="produto flex gap-3 bg-white rounded-xl border border-gray-100 p-3 shadow-sm hover:shadow-md transition"
                                            data-product-card
                                            data-category-id="{{ $section['category_id'] }}"
                                            data-search-text="{{ trim(implode(' ', array_filter([$section['category_name'], $section['subclass_name'], $item->name, $item->description]))) }}"
                                        >
                                            <img
                                                src="{{ $item->cover_url ?? 'https://picsum.photos/200' }}"
                                                alt="{{ $item->name }}"
                                                class="w-24 h-24 object-cover rounded-lg"
                                                loading="lazy"
                                            >

                                            <div class="flex-1 min-w-0">
                                                <h3 class="text-sm font-bold text-gray-900 line-clamp-2">
                                                    {{ $item->name }}
                                                </h3>

                                                @if($item->description)
                                                    <p class="text-xs text-gray-500 mt-1 line-clamp-2">
                                                        {{ $item->description }}
                                                    </p>
                                                @endif

                                                <div class="mt-2 flex items-center justify-between">
                                                    <span
                                                        class="text-base font-extrabold text-gray-900"
                                                        data-price-display
                                                        data-default-price-label="A partir de R$ {{ number_format($defaultDisplayPrice, 2, ',', '.') }}">
                                                        A partir de R$ {{ number_format($defaultDisplayPrice, 2, ',', '.') }}
                                                    </span>

                                                    <button type="button" data-add-to-cart
                                                        class="btn-add inline-flex min-h-12 min-w-32 items-center justify-center gap-2 bg-red-600 text-white text-sm font-bold px-5 py-3 rounded-lg hover:bg-red-700 active:scale-95 transition"
                                                        data-item-kind="product"
                                                        data-item-id="{{ $item->id }}"
                                                        data-quantity="0"
                                                        data-selected="false"
                                                        data-product-config='{{ json_encode($productConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}'
                                                        aria-pressed="false">
                                                        🛒 Levar +
                                                    </button>
                                                </div>

                                                <button
                                                    type="button"
                                                    class="mt-2 hidden inline-flex items-center gap-2 text-xs font-semibold text-orange-600"
                                                    data-selected-summary>
                                                </button>
                                            </div>
                                        </article>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endforeach

                </div>

                <p class="hidden rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-8 text-center text-sm text-gray-500" data-category-empty-state>
                    Nenhum item encontrado para os filtros atuais.
                </p>

            @else
                <p class="text-center text-gray-400 mt-10">
                    Nenhum produto disponível no momento.
                </p>
            @endif
        @endisset

    </div>
</section>

{{-- BOTÃO FIXO CARRINHO --}}
<div id="cartBar" class="hidden fixed bottom-0 left-0 right-0 z-50">
    <div class="max-w-3xl mx-auto px-4 pb-4">

        <button
            type="button"
            class="w-full flex items-center justify-center gap-3 bg-green-600 text-white font-extrabold py-4 rounded-xl shadow-lg hover:bg-green-700 active:scale-95 transition"
            data-cart-button
            data-cart-url="{{ route('cart.index') }}">

            <span class="relative text-2xl">
                🛒
                <span id="cartCount" class="absolute -top-2 -right-2 bg-red-600 text-white text-[10px] px-1.5 rounded-full">
                    0
                </span>
            </span>

            <span data-cart-button-label>Fechar pedido (0)</span>

        </button>

    </div>
</div>

<div class="fixed inset-0 z-[60] hidden" data-product-modal aria-hidden="true">
    <div class="absolute inset-0 bg-gray-950/60" data-modal-backdrop></div>

    <div class="relative flex min-h-full items-end justify-center p-4 sm:items-center">
        <div class="w-full max-w-sm overflow-hidden rounded-[24px] bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="welcome-product-modal-title">
            <div class="flex items-start gap-3 border-b border-gray-100 px-4 py-3">
                <img src="https://picsum.photos/seed/product-modal/120/120" alt="" class="h-14 w-14 rounded-2xl object-cover" data-modal-product-image>

                <div class="min-w-0 flex-1 pt-0.5">
                    <h3 id="welcome-product-modal-title" class="text-[15px] font-extrabold leading-tight text-gray-900" data-modal-product-name></h3>
                    <p class="mt-1 text-[11px] leading-snug text-gray-500" data-modal-product-description></p>
                </div>

                <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-500 transition hover:bg-gray-200 hover:text-gray-700" data-modal-close aria-label="Fechar modal">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                </button>
            </div>

            <div class="max-h-[70vh] space-y-4 overflow-y-auto px-4 py-3">
                <section class="space-y-2.5" data-modal-size-section>
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-[13px] font-extrabold text-gray-900">Tamanho</h4>
                        <span class="text-[10px] font-semibold text-gray-400">Selecione 1</span>
                    </div>

                    <div class="space-y-2" data-modal-size-options></div>
                </section>

                <section class="space-y-2.5" data-modal-additional-section>
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-[13px] font-extrabold text-gray-900">Adicional</h4>
                        <span class="text-[10px] font-semibold text-gray-400">Selecione 1</span>
                    </div>

                    <div class="space-y-2" data-modal-additional-options></div>
                </section>

                <div class="border-t border-dashed border-gray-200 pt-3">
                    <div class="flex items-center justify-between gap-3">
                        <strong class="text-lg font-black text-gray-900">Total</strong>
                        <strong class="text-xl font-black text-orange-600" data-modal-total-price>R$ 0,00</strong>
                    </div>
                    <p class="mt-1 text-[11px] text-gray-500" data-modal-selection-summary></p>
                </div>
            </div>

            <div class="flex gap-2 border-t border-gray-100 px-4 py-3">
                <button type="button" class="inline-flex items-center justify-center rounded-2xl border border-gray-200 px-4 py-3 text-sm font-bold text-gray-700 transition hover:bg-gray-50" data-modal-close>
                    Fechar
                </button>

                <button type="button" class="inline-flex flex-1 items-center justify-center rounded-2xl bg-orange-500 px-4 py-3 text-sm font-extrabold text-white shadow-lg shadow-orange-500/20 transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:bg-orange-300" data-modal-confirm>
                    Confirmar item
                </button>
            </div>
        </div>
    </div>
</div>

</div>
</x-app-layout>
