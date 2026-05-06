<x-app-layout :hideNav="!auth()->check()">

<div class="pt-0 pb-3 sm:pb-4 bg-gray-200 min-h-screen">

<div
    data-welcome-page
    data-store-closed="{{ ($isOpen ?? true) ? '0' : '1' }}"
    data-cart-add-url-template="{{ route('cart.add', ['produto' => '__ID__']) }}"
    data-cart-update-url-template="{{ route('cart.update', ['produto' => '__ID__']) }}"
    data-cart-remove-url-template="{{ route('cart.remove', ['produto' => '__ID__']) }}"
    data-cart-add-promo-combo-url="{{ route('cart.add-promotion-combo') }}"
    data-cart-add-catalog-combo-url-template="{{ route('cart.add-catalog-combo', ['combo' => '__ID__']) }}"
    data-sections-url="{{ $sectionsUrl ?? '' }}"
    data-combos-url="{{ $combosUrl ?? '' }}"
    data-next-sections-offset="{{ (int) ($nextSectionsOffset ?? 0) }}"
    data-next-combos-offset="{{ (int) ($nextCombosOffset ?? 0) }}"
    data-has-more-sections="{{ !empty($hasMoreSections) ? '1' : '0' }}"
    data-has-more-combos="{{ !empty($hasMoreCombos) ? '1' : '0' }}"
    data-section-batch-size="{{ (int) ($sectionBatchSize ?? 0) }}"
    data-combo-batch-size="{{ (int) ($comboBatchSize ?? 0) }}"
    data-cart-state='{{ json_encode($welcomeCart ?? ['items' => [], 'subtotal' => 0, 'count' => 0], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}'>

{{-- HERO MOTOR DE VENDAS --}}
<section class="relative isolate overflow-hidden bg-gradient-to-br from-red-950 via-red-900 to-orange-800 text-white">
    <div class="pointer-events-none absolute -top-40 -right-40 h-[500px] w-[500px] rounded-full bg-orange-500/20 blur-3xl -z-10"></div>
    <div class="pointer-events-none absolute -bottom-20 -left-20 h-72 w-72 rounded-full bg-red-400/10 blur-2xl -z-10"></div>

    @guest
    <div class="absolute right-4 top-4 z-30 sm:right-6 sm:top-6">
        <a
            href="{{ url('/login') }}"
            class="inline-flex items-center gap-1.5 rounded-full border border-white/30 bg-white/10 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-white shadow-lg shadow-black/10 backdrop-blur-md transition hover:bg-white/20 sm:gap-2 sm:px-4 sm:py-2 sm:text-xs focus:outline-none focus:ring-2 focus:ring-white/60 focus:ring-offset-2 focus:ring-offset-red-900"
            aria-label="Entrar na conta"
        >
            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M3 4.75A2.75 2.75 0 015.75 2h4.5A2.75 2.75 0 0113 4.75V6a.75.75 0 01-1.5 0V4.75c0-.69-.56-1.25-1.25-1.25h-4.5c-.69 0-1.25.56-1.25 1.25v10.5c0 .69.56 1.25 1.25 1.25h4.5c.69 0 1.25-.56 1.25-1.25V14a.75.75 0 011.5 0v1.25A2.75 2.75 0 0110.25 18h-4.5A2.75 2.75 0 013 15.25V4.75z" clip-rule="evenodd" />
                <path fill-rule="evenodd" d="M12.22 6.97a.75.75 0 011.06 0l2.5 2.5a.75.75 0 010 1.06l-2.5 2.5a.75.75 0 11-1.06-1.06L13.44 10H8a.75.75 0 010-1.5h5.44l-1.22-1.22a.75.75 0 010-1.06z" clip-rule="evenodd" />
            </svg>
            <span class="sm:hidden">Login</span>
            <span class="hidden sm:inline">Entrar</span>
        </a>
    </div>
    @endguest

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-8 lg:py-9">
        <div class="mx-auto flex max-w-5xl flex-col gap-5 lg:grid lg:grid-cols-[minmax(32rem,40rem)_minmax(18rem,24rem)] lg:justify-center lg:items-center lg:gap-8 xl:grid-cols-[minmax(34rem,42rem)_minmax(19rem,25rem)] xl:gap-10">
            <div class="min-w-0 order-1 lg:w-full lg:max-w-[40rem] xl:max-w-[42rem]">
                <div class="flex flex-col items-start gap-1 text-xs font-semibold uppercase tracking-widest text-yellow-300">
                    <span class="flex items-center gap-1">🔥 OFERTA POR TEMPO LIMITADO</span>
                    <span class="flex items-center gap-1 text-yellow-300/65">⭐ MAIS PEDIDO AGORA</span>
                </div>

                <h1 class="mt-3 flex flex-wrap items-end gap-2 text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight tracking-tight">
                    <span>O combo que resolve sua fome agora</span>
                </h1>

                <p class="mt-2 max-w-md text-base sm:text-lg text-white/80 leading-relaxed">
                    @if(filled(data_get($promotion, 'description')))
                        @php
                            $heroDescription = preg_replace('/(\d)\s+(L|ml)\b/u', '$1$2', (string) data_get($promotion, 'description'));
                            $heroDescriptionParts = preg_split('/\s\+\s/u', (string) $heroDescription, 2);
                        @endphp

                        @if(is_array($heroDescriptionParts) && count($heroDescriptionParts) === 2)
                            <span>{{ $heroDescriptionParts[0] }}</span>
                            <span class="block sm:inline sm:ml-1">+ {{ $heroDescriptionParts[1] }}</span>
                        @else
                            {{ $heroDescription }}
                        @endif
                    @else
                        Pizza quentinha saindo do forno com bebida gelada.
                    @endif
                </p>

                <div class="mt-4 flex items-end justify-center gap-[3px] lg:hidden">
                    <div class="relative z-10">
                        <div class="w-[180px] sm:w-[220px]">
                            <img
                                src="{{ filled(data_get($promoProduct, 'cover_url')) ? data_get($promoProduct, 'cover_url') : asset('images/todos.png') }}"
                                @if(filled(data_get($promoProduct, 'cover_srcset')))
                                    srcset="{{ data_get($promoProduct, 'cover_srcset') }}"
                                @endif
                                sizes="(min-width: 640px) 220px, 180px"
                                class="w-full aspect-square object-contain mix-blend-multiply drop-shadow-2xl"
                                alt="{{ data_get($promoProduct, 'name', 'Pizza destaque') }}"
                                loading="eager"
                                fetchpriority="high"
                                onerror="this.onerror=null;this.src='{{ asset('images/todos.png') }}';this.srcset='';"
                            >
                        </div>
                    </div>

                    @if($promoBeverage)
                        <div class="relative z-20 flex-shrink-0">
                            <div class="rounded-2xl overflow-hidden shadow-xl w-[84px] sm:w-[104px]">
                                <img
                                    src="{{ filled(data_get($promoBeverage, 'cover_url')) ? data_get($promoBeverage, 'cover_url') : asset('images/bebidas.png') }}"
                                    @if(filled(data_get($promoBeverage, 'cover_srcset')))
                                        srcset="{{ data_get($promoBeverage, 'cover_srcset') }}"
                                    @endif
                                    sizes="(min-width: 640px) 104px, 84px"
                                    class="w-full h-24 sm:h-34 object-contain"
                                    alt="{{ data_get($promoBeverage, 'name') }}"
                                    loading="eager"
                                    onerror="this.onerror=null;this.src='{{ asset('images/bebidas.png') }}';this.srcset='';"
                                >
                                <div class="px-2 py-1.5 text-center">
                                    <p class="text-[11px] font-bold text-white truncate">{{ data_get($promoBeverage, 'name') }}</p>
                                    <p class="text-[10px] text-white/75">{{ data_get($promoBeverage, 'volume_label') ?: data_get($promoBeverage, 'volume_ml').'ml' }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                @php
                    $heroComboPrice = (float) data_get($promotion, 'combo_price', 0);
                    $heroComparePrice = (float) data_get($promotion, 'combo_compare_price', 0);
                    $heroSavings = max(0, $heroComparePrice - $heroComboPrice);
                    $showHeroCompare = $heroComparePrice > $heroComboPrice;
                @endphp

                @if($heroComboPrice > 0)
                    <div class="mt-4 flex flex-wrap items-baseline gap-3">
                        @if($showHeroCompare)
                            <span class="text-base text-white/50 line-through">
                                R$ {{ number_format($heroComparePrice, 2, ',', '.') }}
                            </span>
                            <span class="rounded-full bg-emerald-400/20 border border-emerald-400/40 px-2 py-0.5 text-xs font-bold text-emerald-300 uppercase">
                                Economize R$ {{ number_format($heroSavings, 2, ',', '.') }}
                            </span>
                        @endif
                    </div>
                    <div class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight">
                        R$ {{ number_format($heroComboPrice, 2, ',', '.') }}
                    </div>
                @endif

                <div class="mt-4 sm:mt-6 flex flex-wrap items-center gap-3">
                    @if($promoProduct && $promoBeverage && data_get($promotion, 'combo_price'))
                        <form method="POST" action="{{ route('cart.add-promotion-combo') }}">
                            @csrf
                            <button type="submit" data-add-promo-combo class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-6 py-3 text-base font-extrabold text-white shadow-lg shadow-orange-500/30 transition hover:bg-orange-600 hover:scale-105 active:scale-100">
                                ⚡ Pedir agora
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 3a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 13.846 4.632 15 6.414 15H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 5H6.28l-.31-1.243A1 1 0 005 3H3z"/><circle cx="6.5" cy="16.5" r="1.5"/><circle cx="15.5" cy="16.5" r="1.5"/></svg>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="hidden lg:flex order-2 w-full flex-shrink-0 items-end justify-start gap-[3px] lg:max-w-[24rem] xl:max-w-[25rem]">
                <div class="relative z-10">
                    <div class="w-[220px] sm:w-[250px] lg:w-[280px]">
                        <img
                            src="{{ filled(data_get($promoProduct, 'cover_url')) ? data_get($promoProduct, 'cover_url') : asset('images/todos.png') }}"
                            @if(filled(data_get($promoProduct, 'cover_srcset')))
                                srcset="{{ data_get($promoProduct, 'cover_srcset') }}"
                            @endif
                            sizes="(min-width: 1024px) 280px, (min-width: 640px) 250px, 220px"
                            class="w-full aspect-square object-contain mix-blend-multiply drop-shadow-2xl"
                            alt="{{ data_get($promoProduct, 'name', 'Pizza destaque') }}"
                            loading="eager"
                            fetchpriority="high"
                            onerror="this.onerror=null;this.src='{{ asset('images/todos.png') }}';this.srcset='';"
                        >
                    </div>
                </div>

                @if($promoBeverage)
                    <div class="relative z-20 flex-shrink-0">
                        <div class="rounded-2xl overflow-hidden shadow-xl ring-2 ring-white/20 w-[90px] sm:w-[110px] lg:w-[120px]">
                            <img
                                src="{{ filled(data_get($promoBeverage, 'cover_url')) ? data_get($promoBeverage, 'cover_url') : asset('images/bebidas.png') }}"
                                @if(filled(data_get($promoBeverage, 'cover_srcset')))
                                    srcset="{{ data_get($promoBeverage, 'cover_srcset') }}"
                                @endif
                                sizes="(min-width: 1024px) 120px, (min-width: 640px) 110px, 90px"
                                class="w-full h-28 sm:h-36 lg:h-40 object-contain"
                                alt="{{ data_get($promoBeverage, 'name') }}"
                                loading="eager"
                                onerror="this.onerror=null;this.src='{{ asset('images/bebidas.png') }}';this.srcset='';"
                            >
                            <div class="px-2 py-1.5 text-center">
                                <p class="text-[11px] font-bold text-white truncate">{{ data_get($promoBeverage, 'name') }}</p>
                                <p class="text-[10px] text-white/75">{{ data_get($promoBeverage, 'volume_label') ?: data_get($promoBeverage, 'volume_ml').'ml' }}</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

@if(!($isOpen ?? true))
{{-- BANNER: LOJA FECHADA --}}
<div class="relative z-50 bg-gray-900 text-white overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3">
        <div class="closed-banner-marquee" role="status" aria-live="polite">
            <span class="closed-banner-marquee-track">🔒 Estamos fechados agora · {{ $closedMessage ?? 'Próxima abertura indisponível' }}</span>
        </div>
    </div>
</div>
{{-- Overlay sutil nos botões de compra --}}
<style>
    .closed-banner-marquee {
        width: min(100%, 34rem);
        margin-left: auto;
        margin-right: auto;
        overflow: hidden;
        position: relative;
        -webkit-mask-image: linear-gradient(to right, transparent 0%, #000 10%, #000 90%, transparent 100%);
        mask-image: linear-gradient(to right, transparent 0%, #000 10%, #000 90%, transparent 100%);
    }

    .closed-banner-marquee-track {
        display: inline-block;
        white-space: nowrap;
        padding-left: 100%;
        font-size: 0.925rem;
        line-height: 1.3rem;
        color: #d1d5db;
        animation: closed-banner-marquee-rtl 11s linear infinite;
        will-change: transform;
    }

    @keyframes closed-banner-marquee-rtl {
        from { transform: translateX(0); }
        to { transform: translateX(-115%); }
    }

    @media (prefers-reduced-motion: reduce) {
        .closed-banner-marquee-track {
            animation: none;
        }
    }

    [data-store-closed="1"] [data-add-to-cart],
    [data-store-closed="1"] [data-add-promo-combo],
    [data-store-closed="1"] [data-combo-order],
    [data-store-closed="1"] [data-combo-modal-confirm],
    [data-store-closed="1"] [data-pizza-builder-add] {
        opacity: 0.35;
        pointer-events: none;
        cursor: not-allowed;
        filter: grayscale(0.4);
    }
</style>
@endif

<section class="bg-white border-b" data-combos-section>
    <div class="max-w-3xl mx-auto px-4 py-5">

        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xl font-extrabold text-gray-900">Combos</h2>
            <div class="hidden items-center gap-2" data-carousel-controls>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 transition"
                    data-carousel-prev
                    aria-label="Anterior"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                </button>
                <div class="flex items-center gap-1" data-carousel-dots></div>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 transition"
                    data-carousel-next
                    aria-label="Próximo"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                </button>
            </div>
        </div>

        <div class="relative overflow-hidden" data-combos-carousel>
            <div
                class="flex gap-3 will-change-transform"
                style="transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);"
                data-combos-list
            ></div>
        </div>

        <div class="hidden py-4 text-center text-sm text-gray-500" data-combos-loader>
            Carregando combos...
        </div>
        <p class="hidden rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center text-sm text-gray-500" data-combos-empty>
            Nenhum combo ativo no momento.
        </p>
        <div class="h-4" data-combos-sentinel aria-hidden="true"></div>
    </div>
</section>

{{-- MENU DE CATEGORIAS --}}
<section class="bg-white sticky top-0 z-40 border-b">
    <div class="max-w-3xl mx-auto px-4 py-3 overflow-x-auto">
        <div class="flex gap-2">
            @if(!empty($showPizzaBuilder))
                <a
                    href="{{ route('pizza-builder.index') }}"
                    class="flex-shrink-0 inline-flex items-center gap-1 bg-red-700 text-white px-3 py-1 rounded-full text-sm font-bold hover:bg-red-800 transition">
                    🍕 Montar pizza
                </a>
            @endif

            <button type="button" data-category-filter="all" class="categoria-btn bg-green-600 text-white px-3 py-1 rounded-full text-sm">
                Todos
            </button>

            @foreach($categorias as $cat)
                <button type="button" data-category-filter="{{ $cat['id'] }}"
                    class="categoria-btn bg-gray-100 px-3 py-1 rounded-full text-sm"
                    aria-pressed="false">
                    {{ $cat['name'] }}
                </button>
            @endforeach

            @if(!empty($hasBeverages))
                <button type="button" data-category-filter="bebidas"
                    class="categoria-btn bg-gray-100 px-3 py-1 rounded-full text-sm"
                    aria-pressed="false">
                    Bebidas
                </button>
            @endif

        </div>

        <div class="mt-3">
            <label for="menu-search" class="sr-only">Pesquisar no cardápio</label>
            <div class="relative">
                <input
                    id="menu-search"
                    type="search"
                    data-menu-search
                    class="block w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-4 pr-10 text-sm text-gray-900 placeholder:text-gray-400 focus:border-red-300 focus:bg-white focus:ring-0"
                    placeholder="Pesquisar produto ou bebida"
                    autocomplete="off"
                >
                <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
                    </svg>
                </span>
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
            @if(!empty($feedSections))

                <div class="space-y-4" data-products-list>
                    @include('partials.welcome-feed-sections', ['feedSections' => $feedSections, 'productAdditionalsByClass' => $productAdditionalsByClass ?? []])

                    <div class="hidden py-4 text-center text-sm text-gray-500" data-feed-loader>
                        Carregando mais itens...
                    </div>
                    <div class="hidden py-4 text-center text-xs text-gray-400" data-feed-end>
                        Todos os itens foram carregados.
                    </div>
                    <div class="h-4" data-feed-sentinel aria-hidden="true"></div>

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
                <img src="{{ asset('images/todos.png') }}" alt="" class="h-14 w-14 rounded-2xl object-cover" sizes="56px" data-modal-product-image>

                <div class="min-w-0 flex-1 pt-0.5">
                    <h3 id="welcome-product-modal-title" class="text-[15px] font-extrabold leading-tight text-gray-900" data-modal-product-name></h3>
                    <p class="mt-1 text-[11px] leading-snug text-gray-500" data-modal-product-description></p>
                </div>

                <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-500 transition hover:bg-gray-200 hover:text-gray-700" data-modal-close aria-label="Fechar modal">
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
                <p class="hidden w-full pb-1 text-center text-xs font-semibold text-orange-500" data-modal-hint></p>
                <div class="flex w-full gap-2">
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

</div>
</div>
</x-app-layout>

{{-- MODAL DE COMBO --}}
<div class="fixed inset-0 z-[60] hidden" data-combo-modal aria-hidden="true">
    <div class="absolute inset-0 bg-gray-950/60" data-combo-modal-backdrop></div>

    <div class="relative flex min-h-full items-end justify-center p-4 sm:items-center">
        <div class="w-full max-w-sm overflow-hidden rounded-[24px] bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="combo-modal-title">

            <div class="flex items-start gap-3 border-b border-gray-100 px-4 py-3">
                <img src="{{ asset('images/todos.png') }}" alt="" class="h-14 w-14 flex-shrink-0 rounded-2xl object-cover" data-combo-modal-image>
                <div class="min-w-0 flex-1 pt-0.5">
                    <h3 id="combo-modal-title" class="text-[15px] font-extrabold leading-tight text-gray-900" data-combo-modal-name></h3>
                    <p class="mt-1 text-[11px] leading-snug text-gray-500" data-combo-modal-summary></p>
                </div>
                <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-500 transition hover:bg-gray-200 hover:text-gray-700" data-combo-modal-close aria-label="Fechar">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>

            <div class="max-h-[50vh] divide-y divide-gray-100 overflow-y-auto px-4 py-2" data-combo-modal-items></div>

            <div class="border-t border-gray-100 px-4 py-3">
                <div class="mb-3 flex items-center justify-between">
                    <span class="text-sm font-bold text-gray-600">Total</span>
                    <span class="text-xl font-black text-gray-900" data-combo-modal-total></span>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="inline-flex items-center justify-center rounded-2xl border border-gray-200 px-4 py-3 text-sm font-bold text-gray-700 transition hover:bg-gray-50" data-combo-modal-close>
                        Fechar
                    </button>
                    <button type="button" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-2xl bg-orange-500 px-4 py-3 text-sm font-extrabold text-white shadow-lg shadow-orange-500/20 transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:bg-orange-300" data-combo-modal-confirm>
                        ⚡ Adicionar combo
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>
