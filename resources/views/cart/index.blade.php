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
        class="py-4"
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
                                    <div class="rounded-lg border border-gray-200 p-3 cart-row"
                                         data-item-id="{{ $it['id'] }}"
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
                                                <div class="mt-0.5 text-sm text-gray-500">
                                                    R$ {{ number_format((float)($it['price'] ?? 0), 2, ',', '.') }}
                                                </div>

                                                {{-- Controles: quantidade (+/-) / remover --}}
                                                <div class="mt-3 flex flex-col xs:flex-row xs:items-center gap-2">
                                                    <div class="inline-flex items-center rounded-md ring-1 ring-gray-300 overflow-hidden">
                                                        <button type="button"
                                                                class="qty-btn px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                                                data-delta="-1" aria-label="Diminuir">
                                                            –
                                                        </button>
                                                        <input type="text"
                                                               class="qty-input w-10 flex-none text-center text-sm py-2 outline-none"
                                                            value="{{ (int)($it['qty'] ?? 0) }}" inputmode="numeric" aria-label="Quantidade" readonly>
                                                        <button type="button"
                                                                class="qty-btn px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                                                data-delta="1" aria-label="Aumentar">
                                                            +
                                                        </button>
                                                    </div>

                                                    {{-- Remover (única ação de exclusão) --}}
                                                    <form method="POST" action="{{ route('cart.remove', $it['id']) }}" class="xs:ml-2 remove-form">
                                                        @csrf @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            class="remove-btn inline-flex items-center gap-2 rounded-md border border-red-300 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-400/30"
                                                        >
                                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                                <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 100 2h.293l.853 10.235A2 2 0 007.139 18h5.722a2 2 0 001.993-1.765L15.707 6H16a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zm-1 6a1 1 0 112 0v6a1 1 0 11-2 0V8zm4 0a1 1 0 112 0v6a1 1 0 11-2 0V8z" clip-rule="evenodd"/>
                                                            </svg>
                                                            Remover
                                                        </button>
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
                                   class="w-full xs:w-auto inline-flex justify-center rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                                    Continuar comprando
                                </a>
                            </div>
                        </div>

                        {{-- Resumo / Checkout --}}
                        <aside class="lg:pl-2">
                            <div class="rounded-lg border border-gray-200 p-4 lg:sticky lg:top-4">
                                <h3 class="text-base font-semibold text-gray-900">Resumo</h3>

                                <dl class="mt-3 space-y-1 text-sm">
                                    <div class="flex justify-between">
                                        <dt class="text-gray-600">Subtotal</dt>
                                        <dd class="font-semibold" id="cart-subtotal">
                                            R$ {{ number_format($cart['subtotal'], 2, ',', '.') }}
                                        </dd>
                                    </div>
                                </dl>

                                @guest
                                    <div class="mt-4 flex flex-col gap-2">
                                        <a href="{{ route('login') }}"
                                           class="w-full inline-flex items-center justify-center rounded-md bg-pink-600 px-5 py-3 text-sm font-semibold text-white hover:bg-pink-700">
                                           Entrar para finalizar
                                        </a>
                                        @if (Route::has('register'))
                                            <a href="{{ route('register') }}"
                                               class="w-full inline-flex items-center justify-center rounded-md bg-white px-5 py-3 text-sm font-semibold text-gray-900 ring-1 ring-gray-200 hover:bg-gray-50">
                                               Criar conta
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <div class="mt-4">
                                        <form method="POST" action="{{ route('checkout.store') }}">
                                            @csrf
                                            <x-primary-button class="w-full justify-center bg-pink-600 hover:bg-pink-700">
                                                Pagar com Pix
                                            </x-primary-button>
                                        </form>
                                    </div>
                                @endguest
                            </div>
                        </aside>
                    </div>
                </div>
            @endif
        </div>
    </div>

</x-app-layout>

