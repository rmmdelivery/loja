{{-- resources/views/cart/index.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">Carrinho</h2>
                <h6 class="mt-0.5 text-[10px] sm:text-xs text-gray-500">resources\views\cart\index.blade.php</h6>
            </div>
        </div>
    </x-slot>

    <div
        class="py-4 pb-28 sm:pb-6"
        data-cart-page
        data-update-url-template="{{ route('cart.update', ['produto' => '__ID__']) }}"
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
                    <a href="{{ url('/') }}" class="text-indigo-600 hover:text-indigo-700 font-medium">Voltar à vitrine</a>.
                </div>
            @else
                <div class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-5">
                    {{-- Grade principal: lista (lg:col-span-2) + resumo (lg:col-span-1) --}}
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5">
                        {{-- Lista de itens --}}
                        <div class="lg:col-span-2">
                            <div class="space-y-3" id="cart-items">
                                @foreach($cart['items'] as $it)
                                     <div class="rounded-2xl border border-gray-200 bg-white p-3 shadow-sm transition-all duration-200 cart-row"
                                         data-item-id="{{ $it['key'] ?? $it['id'] }}"
                                         data-price="{{ number_format((float)($it['price'] ?? 0), 2, '.', '') }}">
                                        <div class="flex items-start gap-3">
                                            <img
                                                src="{{ $it['image'] ?? 'https://picsum.photos/seed/placeholder/96/96' }}"
                                                class="h-16 w-16 sm:h-20 sm:w-20 rounded object-cover border"
                                                alt="{{ $it['name'] ?? 'Produto' }}"
                                                loading="lazy"
                                            >
                                            <div class="min-w-0 flex-1">
                                                <div class="font-semibold text-gray-900 truncate">{{ $it['name'] }}</div>
                                                @if(!empty($it['summary']))
                                                    <div class="mt-0.5 text-xs text-gray-500">
                                                        {{ $it['summary'] }}
                                                    </div>
                                                @endif
                                                <div class="mt-0.5 text-sm text-gray-500">
                                                    R$ {{ number_format((float)($it['price'] ?? 0), 2, ',', '.') }}
                                                </div>

                                                {{-- Controles: quantidade (+/-) / remover --}}
                                                <div class="mt-3 flex flex-col xs:flex-row xs:items-center gap-2">
                                                    <div class="inline-flex items-center rounded-xl ring-1 ring-gray-300 overflow-hidden">
                                                        <button type="button"
                                                                class="qty-btn px-2.5 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                                                data-delta="-1" aria-label="Diminuir">
                                                            –
                                                        </button>
                                                        <input type="text"
                                                               class="qty-input w-9 flex-none text-center text-sm py-2 outline-none"
                                                            value="{{ (int)($it['qty'] ?? 0) }}" inputmode="numeric" aria-label="Quantidade" readonly>
                                                        <button type="button"
                                                                class="qty-btn px-2.5 py-2 text-sm text-gray-700 hover:bg-gray-50"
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
                                        <div class="mt-3 flex items-center justify-between text-sm text-gray-600 sm:hidden">
                                            <span>Total do item</span>
                                            <span class="font-semibold text-gray-900 item-total">
                                                R$ {{ number_format(((int)($it['qty'] ?? 0)) * ((float)($it['price'] ?? 0)), 2, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Ações de lista --}}
                            <div class="mt-4 flex flex-col xs:flex-row xs:items-center gap-2">
                                <a href="{{ url('/') }}"
                                   class="w-full xs:w-auto inline-flex items-center justify-center text-sm font-semibold text-gray-500 transition hover:text-gray-700 focus:outline-none">
                                    ← Continuar comprando
                                </a>
                            </div>
                        </div>

                        {{-- Resumo / Checkout --}}
                        <aside class="lg:pl-2">
                            <div class="rounded-3xl border border-gray-200 bg-white p-5 shadow-sm transition-shadow duration-200 lg:sticky lg:top-4" data-summary-panel>
                                <h3 class="text-base font-semibold text-gray-900">Resumo</h3>

                                <p class="mt-4 text-sm text-gray-500" data-cart-meta>
                                    {{ (int) ($cart['count'] ?? 0) }} itens
                                </p>

                                <div class="mt-4 rounded-2xl bg-gray-50 px-4 py-4">
                                    <p class="text-sm font-semibold uppercase tracking-wide text-gray-500">Total</p>
                                    <p class="mt-2 text-[2.1rem] font-black tracking-tight text-gray-900 sm:text-[2.35rem]" id="cart-subtotal" data-cart-total>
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

                <div class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 px-4 py-3 shadow-[0_-10px_30px_rgba(15,23,42,0.12)] backdrop-blur sm:hidden" data-mobile-checkout-bar>
                    <div class="mx-auto flex max-w-6xl items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total</p>
                            <p class="truncate text-lg font-black text-gray-900" data-mobile-cart-meta>
                                {{ (int) ($cart['count'] ?? 0) }} itens
                            </p>
                        </div>

                        <a href="{{ route('checkout.customer.create') }}"
                           class="inline-flex shrink-0 items-center justify-center rounded-2xl bg-orange-500 px-4 py-3 text-sm font-extrabold text-white shadow-lg shadow-orange-500/20 transition hover:bg-orange-600"
                           data-mobile-cart-checkout-button>
                            🛒 Finalizar ({{ (int) ($cart['count'] ?? 0) }}) • R$ {{ number_format($cart['subtotal'], 0, ',', '.') }}
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>

</x-app-layout>

