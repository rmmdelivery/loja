<x-app-layout :hideNav="true">

<div class="py-3 sm:py-4 bg-gray-200 min-h-screen">

<div
    data-welcome-page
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
    data-cart-state='{{ json_encode($welcomeCart ?? ['items' => [], 'subtotal' => 0, 'count' => 0]) }}'>

{{-- HERO OTIMIZADO PARA CONVERSÃO --}}
<section class="relative isolate overflow-hidden bg-gradient-to-br from-red-950 via-red-900 to-orange-800 text-white">

    <div class="max-w-7xl mx-auto px-4 py-6">

        <div class="max-w-3xl">

            <div class="text-xs font-bold uppercase tracking-widest text-yellow-300">
                🔥 Mais pedido agora
            </div>

            <h1 class="mt-2 text-3xl sm:text-4xl font-extrabold leading-tight">
                Peça rápido e receba em minutos 🍕🔥
            </h1>

            <p class="mt-2 text-white/80 text-sm">
                Combo pronto, mais barato e confirmado na hora.
            </p>

            {{-- PREÇO --}}
            @php
                $price = (float) data_get($promotion, 'combo_price', 0);
                $compare = (float) data_get($promotion, 'combo_compare_price', 0);
            @endphp

            @if($price > 0)
                <div class="mt-4">
                    @if($compare > $price)
                        <div class="text-sm line-through text-white/50">
                            R$ {{ number_format($compare, 2, ',', '.') }}
                        </div>
                        <div class="text-xs text-green-400 font-bold">
                            Economize R$ {{ number_format($compare - $price, 2, ',', '.') }}
                        </div>
                    @endif

                    <div class="text-4xl font-extrabold">
                        R$ {{ number_format($price, 2, ',', '.') }}
                    </div>
                </div>
            @endif

            {{-- BOTÃO --}}
            <div class="mt-5">
                <form method="POST" action="{{ route('cart.add-promotion-combo') }}">
                    @csrf
                    <button type="submit"
                        class="w-full bg-yellow-400 text-black font-extrabold py-4 rounded-xl text-lg shadow-lg hover:scale-105 transition">
                        ⚡ Pedir agora (1 clique)
                    </button>
                </form>
            </div>

        </div>
    </div>
</section>

{{-- COMBOS --}}
<section class="bg-white border-b" data-combos-section>
    <div class="max-w-3xl mx-auto px-4 py-5">

        <div class="mb-4">
            <h2 class="text-xl font-extrabold text-gray-900">
                🔥 Peça rápido (combos prontos)
            </h2>
            <p class="text-sm text-gray-500">
                Mais baratos e mais rápidos que montar separado
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" data-combos-list></div>

        <div class="hidden py-4 text-center text-sm text-gray-500" data-combos-loader>
            Carregando...
        </div>

    </div>
</section>

{{-- MENU --}}
<section class="bg-white sticky top-0 z-40 border-b">
    <div class="max-w-3xl mx-auto px-4 py-3 overflow-x-auto">
        <div class="flex gap-2">

            <button data-category-filter="all"
                class="bg-red-600 text-white px-3 py-1 rounded-full text-sm">
                ⭐ Mais pedidos
            </button>

            @foreach($categorias as $cat)
                <button data-category-filter="{{ $cat['id'] }}"
                    class="bg-gray-100 px-3 py-1 rounded-full text-sm">
                    {{ $cat['name'] }}
                </button>
            @endforeach

        </div>
    </div>
</section>

{{-- PRODUTOS --}}
<section class="bg-white pb-28">
    <div class="max-w-3xl mx-auto px-4 py-6">

        <div class="mb-4">
            <h2 class="text-xl font-extrabold text-gray-900">
                Cardápio completo
            </h2>
            <p class="text-sm text-gray-500">
                Escolha ou monte do seu jeito
            </p>
        </div>

        <div data-products-list>
            @include('partials.welcome-feed-sections', ['feedSections' => $feedSections])
        </div>

    </div>
</section>

{{-- BOTÃO CARRINHO --}}
<div id="cartBar" class="fixed bottom-0 left-0 right-0 z-50">
    <div class="max-w-3xl mx-auto px-4 pb-4">

        <button
            class="w-full bg-green-600 text-white font-extrabold py-4 rounded-xl shadow-lg hover:bg-green-700 transition"
            data-cart-button>

            🛒 Finalizar pedido agora

        </button>

    </div>
</div>

</div>
</div>
</x-app-layout>
