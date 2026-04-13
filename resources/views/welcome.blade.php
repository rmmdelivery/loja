<x-app-layout>
    @php
        $promoProduct = $promotion?->products?->first();
        $promoBeverage = $promotion?->beverages?->first();
    @endphp

{{-- HERO MOTOR DE VENDAS --}}
<section class="relative isolate overflow-hidden bg-gradient-to-br from-red-950 via-red-900 to-orange-800 text-white">
    {{-- Glow decorativo --}}
    <div class="pointer-events-none absolute -top-40 -right-40 h-[500px] w-[500px] rounded-full bg-orange-500/20 blur-3xl -z-10"></div>
    <div class="pointer-events-none absolute -bottom-20 -left-20 h-72 w-72 rounded-full bg-red-400/10 blur-2xl -z-10"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-14">
        <div class="flex flex-col lg:flex-row lg:items-center gap-8 lg:gap-12">

            {{-- TEXTO --}}
            <div class="flex-1 min-w-0 order-2 lg:order-1">

                <span class="inline-flex items-center gap-1.5 rounded-full border border-yellow-400/40 bg-yellow-400/15 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-yellow-300">
                    🍕 Mais pedida hoje
                </span>

                <h1 class="mt-4 text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight tracking-tight">
                    {{ $promoProduct?->name ?? 'Pizza especial do dia' }}
                </h1>

                <p class="mt-3 max-w-md text-sm sm:text-base text-white/75 leading-relaxed">
                    {{ $promotion?->description ?? 'Pizza quentinha saindo do forno com bebida gelada.' }}
                </p>

                {{-- BADGE PROMO --}}
                <div class="mt-4 inline-flex items-center gap-2 rounded-lg border border-white/15 bg-white/10 px-4 py-2 text-sm font-semibold backdrop-blur-sm">
                    🔥 {{ $promotion?->title ?? 'Combo Pizza + Bebida com desconto' }}
                </div>

                {{-- PREÇO --}}
                @if($promotion?->combo_price)
                    <div class="mt-5 flex flex-wrap items-baseline gap-3">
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

                {{-- CTA --}}
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    @if($promoProduct && $promoBeverage && $promotion?->combo_price && Route::has('cart.add-promotion-combo'))
                            <form method="POST" action="{{ route('checkout.combo-direto') }}">
                            @csrf
                            <button class="inline-flex items-center gap-2 rounded-xl bg-yellow-400 px-6 py-3 text-base font-extrabold text-gray-900 shadow-lg shadow-yellow-500/30 transition hover:bg-yellow-300 hover:scale-105 active:scale-100">
                                Pedir combo agora
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 3a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 13.846 4.632 15 6.414 15H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 5H6.28l-.31-1.243A1 1 0 005 3H3z"/><circle cx="6.5" cy="16.5" r="1.5"/><circle cx="15.5" cy="16.5" r="1.5"/></svg>
                            </button>
                        </form>
                        <a href="#produtos" class="text-sm font-medium text-white/60 underline-offset-4 hover:text-white/90 hover:underline transition">
                            Ver cardápio completo
                        </a>
                    @else
                        <a href="#produtos" class="inline-flex items-center gap-2 rounded-xl bg-yellow-400 px-6 py-3 text-base font-extrabold text-gray-900 shadow-lg transition hover:bg-yellow-300 hover:scale-105">
                            Ver cardápio
                        </a>
                    @endif
                </div>
            </div>

            {{-- IMAGENS PIZZA + BEBIDA --}}
            <div class="order-1 lg:order-2 flex-shrink-0 flex items-end justify-center lg:justify-end gap-3 lg:gap-4">

                {{-- PIZZA --}}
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

                {{-- BEBIDA --}}
                @if($promoBeverage)
                    <div class="relative z-20 flex-shrink-0">
                        <div class="rounded-2xl overflow-hidden shadow-xl ring-2 ring-white/20 bg-white w-[90px] sm:w-[110px] lg:w-[120px]">
                            <img
                                src="{{ $promoBeverage->cover_url }}"
                                class="w-full h-28 sm:h-36 lg:h-40 object-cover"
                                alt="{{ $promoBeverage->brand }} {{ $promoBeverage->name }}"
                                loading="eager"
                            >
                            <div class="bg-white px-2 py-1.5 text-center">
                                <p class="text-[11px] font-bold text-gray-900 truncate">{{ $promoBeverage->brand }}</p>
                                <p class="text-[10px] text-gray-500">{{ $promoBeverage->volume_ml }}ml</p>
                            </div>
                        </div>
                    </div>
                @endif

            </div>

        </div>
    </div>
</section>


    {{-- MAIS PEDIDAS --}}
    <section id="produtos" class="bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">

            {{-- Cabeçalho da seção --}}
            <div class="flex items-end justify-between gap-4 border-b border-gray-100 pb-5">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-red-600">Destaque do cardápio</p>
                    <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-900">
                        Mais Pedidas
                    </h2>
                </div>
                @if(Route::has('produto.show'))
                    <a href="#" class="hidden sm:inline-flex items-center gap-1 text-sm font-medium text-gray-500 hover:text-red-600 transition">
                        Ver cardápio completo
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                    </a>
                @endif
            </div>

            @isset($produtos)
                @php $top5 = $produtos->take(5); @endphp

                @if($top5->isNotEmpty())
                    <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 sm:gap-5">
                        @foreach($top5 as $i => $p)
                            <article class="group relative bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">

                                {{-- Badge de posição --}}
                                <div class="absolute top-2 left-2 z-10 flex h-6 w-6 items-center justify-center rounded-full {{ $i === 0 ? 'bg-yellow-400 text-gray-900' : 'bg-white/80 text-gray-700' }} text-xs font-extrabold shadow backdrop-blur-sm">
                                    {{ $i + 1 }}
                                </div>

                                {{-- Imagem --}}
                                <div class="aspect-square overflow-hidden bg-gray-50">
                                    <img
                                        src="{{ $p->cover_url }}"
                                        alt="{{ $p->name }}"
                                        loading="{{ $i < 2 ? 'eager' : 'lazy' }}"
                                        fetchpriority="{{ $i === 0 ? 'high' : 'auto' }}"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                    >
                                </div>

                                {{-- Info --}}
                                <div class="p-3">
                                    <h3 class="text-sm font-semibold text-gray-900 line-clamp-2 leading-snug">
                                        {{ $p->name }}
                                    </h3>

                                    <div class="mt-2 flex items-center justify-between gap-2">
                                        <span class="text-base font-extrabold text-gray-900">
                                            R$ {{ number_format($p->display_price, 2, ',', '.') }}
                                        </span>

                                        @if(Route::has('cart.add'))
                                                <a
                                                    href="{{ route('bebidas.selecionar', $p) }}"
                                                    class="inline-flex items-center rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 active:scale-95 transition"
                                                    aria-label="Pedir {{ $p->name }}"
                                                >
                                                    + Pedir
                                                </a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="mt-8 text-center text-gray-400">Nenhum produto disponível no momento.</p>
                @endif
            @endisset

        </div>
    </section>
</x-app-layout>