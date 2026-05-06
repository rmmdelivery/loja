{{-- resources/views/cart/index.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="truncate text-lg font-semibold leading-tight text-gray-800 sm:text-xl">Carrinho</h2>
            </div>
        </div>
    </x-slot>

    <div
        class="py-4 pb-28 sm:pb-6"
        data-cart-page
        data-home-url="{{ $homeUrl ?? url('/') }}"
        data-update-url-template="{{ route('cart.update', ['produto' => '__ID__']) }}"
        data-cart-state='{{ json_encode($cart ?? ['items' => [], 'subtotal' => 0, 'count' => 0], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}'
    >
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    {{ session('status') }}
                </div>
            @endif

            @if(empty($cart['items']))
                <div class="bg-white shadow-sm sm:rounded-lg p-5 text-gray-600">
                    Seu carrinho está vazio.
                    <a href="{{ $homeUrl ?? url('/') }}" data-continue-shopping-link class="font-semibold text-gray-800 underline decoration-gray-300 underline-offset-2 transition-colors duration-100 hover:text-red-700 hover:decoration-red-300">Voltar à vitrine</a>.
                </div>
            @else
                @php
                    $cartItems = collect($cart['items'] ?? []);
                    $hasBeverageInCart = $cartItems->contains(function ($item) {
                        $type = (string) ($item['type'] ?? '');

                        return $type === 'beverage';
                    });
                @endphp
                <div class="rounded-[28px] bg-white p-4 shadow-sm ring-1 ring-gray-100 sm:rounded-3xl sm:p-5">
                    {{-- Grade principal: lista (lg:col-span-2) + resumo (lg:col-span-1) --}}
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5">
                        {{-- Lista de itens --}}
                        <div class="lg:col-span-2">
                            <div class="space-y-3" id="cart-items">
                                @foreach($cart['items'] as $it)
                                     <div class="rounded-[20px] border border-gray-200 bg-white p-3 shadow-sm transition-all duration-200 cart-row"
                                         data-item-id="{{ $it['key'] ?? $it['id'] }}"
                                         data-price="{{ number_format((float)($it['price'] ?? 0), 2, '.', '') }}">
                                        <div class="flex items-start gap-2.5">
                                            <img
                                                src="{{ $it['image'] ?? asset('images/todos.png') }}"
                                                class="h-14 w-14 rounded-xl border border-gray-200 object-cover sm:h-20 sm:w-20"
                                                alt="{{ $it['name'] ?? 'Produto' }}"
                                                loading="lazy"
                                            >
                                            <div class="min-w-0 flex-1">
                                                <div class="truncate text-sm font-semibold text-gray-900 sm:text-base">{{ $it['name'] }}</div>
                                                @if(!empty($it['summary']))
                                                    <div class="mt-0.5 text-[11px] text-gray-500 sm:text-xs">
                                                        {{ $it['summary'] }}
                                                    </div>
                                                @endif
                                                <div class="mt-0.5 text-sm text-gray-500">
                                                    R$ {{ number_format((float)($it['price'] ?? 0), 2, ',', '.') }}
                                                </div>

                                                {{-- Controles: quantidade (+/-) / remover --}}
                                                <div class="mt-3 flex flex-col xs:flex-row xs:items-center gap-2">
                                                    <div class="inline-flex items-center overflow-hidden rounded-xl bg-gray-50 ring-1 ring-gray-200">
                                                        <button type="button"
                                                                class="qty-btn inline-flex h-8 w-8 items-center justify-center text-sm font-bold text-gray-700 transition hover:bg-white"
                                                                data-delta="-1" aria-label="Diminuir">
                                                            –
                                                        </button>
                                                        <input type="text"
                                                               class="qty-input w-10 shrink-0 bg-transparent text-center text-sm font-semibold outline-none"
                                                            value="{{ (int)($it['qty'] ?? 0) }}" inputmode="numeric" aria-label="Quantidade" readonly>
                                                        <button type="button"
                                                                class="qty-btn inline-flex h-8 w-8 items-center justify-center text-sm font-bold text-gray-700 transition hover:bg-white"
                                                                data-delta="1" aria-label="Aumentar">
                                                            +
                                                        </button>
                                                    </div>

                                                    <form method="POST" action="{{ route('cart.remove', $it['key'] ?? $it['id']) }}" class="hidden remove-form">
                                                        @csrf @method('DELETE')
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Subtotal do item (útil no mobile) --}}
                                        <div class="mt-2.5 flex items-center justify-between text-sm text-gray-600 sm:hidden">
                                            <span class="text-xs font-medium uppercase tracking-wide text-gray-400">Total do item</span>
                                            <span class="font-semibold text-gray-900 item-total">
                                                R$ {{ number_format(((int)($it['qty'] ?? 0)) * ((float)($it['price'] ?? 0)), 2, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Ações de lista --}}
                            <div class="mt-5 flex flex-col xs:flex-row xs:items-center gap-2">
                                <a href="{{ $homeUrl ?? url('/') }}" data-continue-shopping-link
                                   class="w-full xs:w-auto inline-flex items-center justify-center text-sm font-semibold text-gray-700 transition-colors duration-100 hover:text-red-700 focus:outline-none">
                                    ← Continuar comprando
                                </a>

                                @if(! $hasBeverageInCart)
                                    <a
                                        href="{{ route('home', ['categoria' => 'bebidas']) }}#produtos"
                                        data-beverage-suggestion-link
                                        class="w-full xs:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition-colors duration-100 hover:bg-orange-600 focus:outline-none"
                                    >
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M4 3a1 1 0 00-1 1v3a6 6 0 005 5.917V15H6a1 1 0 000 2h8a1 1 0 100-2h-2v-2.083A6 6 0 0017 7V4a1 1 0 00-1-1H4zm1 2v2a4 4 0 008 0V5H5z" clip-rule="evenodd"/>
                                        </svg>
                                        Que tal uma bebida bem gelada?
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Resumo / Checkout --}}
                        <aside class="hidden lg:block lg:pl-2">
                            <div class="rounded-[28px] border border-gray-200 bg-white p-5 shadow-sm transition-shadow duration-200 lg:sticky lg:top-4" data-summary-panel>
                                <h3 class="text-base font-semibold text-gray-900">Resumo</h3>

                                <p class="mt-4 text-sm text-gray-500" data-cart-meta>
                                    {{ (int) ($cart['count'] ?? 0) }} itens
                                </p>

                                <div class="mt-4 rounded-[24px] bg-gradient-to-br from-gray-50 to-white px-4 py-5 ring-1 ring-gray-100">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-gray-500">Total</p>
                                    <p class="mt-2 text-[2.2rem] font-black tracking-tight text-gray-900 sm:text-[2.5rem]" id="cart-subtotal" data-cart-total>
                                        R$ {{ number_format($cart['subtotal'], 2, ',', '.') }}
                                    </p>
                                </div>

                                <div class="mt-6">
                                    <a href="{{ route('checkout.customer.create') }}"
                                       class="w-full inline-flex items-center justify-center rounded-2xl bg-orange-500 px-5 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-orange-500/20 transition hover:bg-orange-600"
                                       data-cart-checkout-button>
                                       Finalizar • R$ {{ number_format($cart['subtotal'], 2, ',', '.') }}
                                    </a>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>

                <div class="fixed inset-x-0 bottom-0 z-40 px-4 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] pt-2.5 sm:hidden" data-mobile-checkout-bar>
                    <div class="mx-auto flex max-w-6xl items-center gap-3 rounded-[24px] border border-gray-200 bg-white/92 px-4 py-2.5 shadow-[0_-10px_24px_rgba(15,23,42,0.10)] backdrop-blur">
                        <div class="min-w-0 flex-1">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-gray-500">Total</p>
                            <p class="truncate text-[1.38rem] font-black leading-none text-gray-900" data-mobile-cart-total>
                                R$ {{ number_format($cart['subtotal'], 2, ',', '.') }}
                            </p>
                        </div>

                        <a href="{{ route('checkout.customer.create') }}"
                                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-2xl bg-orange-500 px-6 py-2.5 text-[14.5px] font-extrabold text-white shadow-lg shadow-orange-500/20 transition hover:bg-orange-600"
                           data-mobile-cart-checkout-button>
                            Finalizar pedido
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>

</x-app-layout>

