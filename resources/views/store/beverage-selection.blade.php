<x-app-layout>
    <div class="min-h-screen bg-gray-50">

        {{-- BARRA DE PIZZA SELECIONADA --}}
        <div class="bg-gradient-to-r from-red-800 to-orange-700 text-white">
            <div class="mx-auto max-w-2xl px-4 py-5 sm:px-6">
                <a
                    href="{{ $bebidas->isNotEmpty() ? url('/') : route('cart.index') }}"
                    class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-white/80 transition-colors duration-100 hover:text-white"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd"/></svg>
                    {{ $bebidas->isNotEmpty() ? 'Voltar ao cardápio' : 'Voltar ao carrinho' }}
                </a>

                <div class="flex items-center gap-4">
                    <div class="h-16 w-16 flex-shrink-0 overflow-hidden rounded-xl ring-2 ring-white/20 sm:h-20 sm:w-20">
                        <img
                            src="{{ $pizza->cover_url }}"
                            srcset="{{ $pizza->cover_srcset }}"
                            sizes="(min-width: 640px) 80px, 64px"
                            alt="{{ $pizza->name }}"
                            class="h-full w-full object-cover"
                            loading="eager"
                        >
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-widest text-red-200">Sua pizza</p>
                        <h1 class="mt-0.5 text-lg font-extrabold leading-tight sm:text-xl">
                            {{ $pizza->name }}
                        </h1>
                        <p class="text-base font-bold text-yellow-300">
                            R$ {{ number_format($pizza->display_price, 2, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- SELEÇÃO DE BEBIDA --}}
        <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6">

            <div class="mb-5">
                <h2 class="text-xl font-extrabold text-gray-900">Adicione uma bebida</h2>
                <p class="mt-1 text-sm text-gray-500">Opcional — você pode pular esta etapa</p>
            </div>

            <form
                method="POST"
                action="{{ route('bebidas.finalizar', $pizza) }}"
                id="beverage-form"
            >
                @csrf
                {{-- hidden input sincronizado com o radio selecionado --}}
                <input type="hidden" name="beverage_id" value="" id="hidden-beverage-id">

                @if($bebidas->isNotEmpty())
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach($bebidas as $b)
                            <label
                                class="beverage-card cursor-pointer"
                                data-value="{{ $b->id }}"
                            >
                                <input
                                    type="radio"
                                    name="_beverage_visual"
                                    value="{{ $b->id }}"
                                    class="sr-only"
                                >
                                <div class="beverage-card-inner rounded-xl border-2 border-gray-200 p-2 text-center transition hover:border-red-400">
                                    <div class="overflow-hidden rounded-lg">
                                        <img
                                            src="{{ $b->cover_url }}"
                                            srcset="{{ $b->cover_srcset }}"
                                            sizes="(min-width: 640px) 33vw, 50vw"
                                            alt="{{ $b->brand }} {{ $b->name }}"
                                            class="h-24 w-full object-cover sm:h-28"
                                            loading="lazy"
                                        >
                                    </div>
                                    <div class="mt-2 px-0.5">
                                        <p class="truncate text-xs font-bold text-gray-900">{{ $b->brand }}</p>
                                        <p class="truncate text-[11px] text-gray-500">{{ $b->name }}</p>
                                        @if(isset($b->volume_ml) && $b->volume_ml)
                                            <p class="text-[11px] text-gray-400">{{ $b->volume_label ?: $b->volume_ml.'ml' }}</p>
                                        @endif
                                        <p class="mt-1 text-xs font-extrabold text-red-600">
                                            R$ {{ number_format((float) $b->price, 2, ',', '.') }}
                                        </p>
                                    </div>
                                    {{-- checkmark --}}
                                    <div class="beverage-check mt-1.5 hidden h-5 w-5 mx-auto items-center justify-center rounded-full bg-red-600">
                                        <svg class="h-3 w-3 text-white" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-gray-300 py-8 text-center text-sm text-gray-400">
                        Nenhuma bebida disponível no momento.
                    </p>
                @endif

                {{-- AÇÕES --}}
                <div class="mt-6 flex flex-col gap-3 sm:flex-row-reverse">
                    {{-- Confirmar (com bebida selecionada, se houver) --}}
                    <button
                        type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-6 py-3 text-base font-extrabold text-white shadow-lg shadow-red-500/25 transition hover:bg-red-700 active:scale-95 sm:w-auto sm:flex-1"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path d="M3 3a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 13.846 4.632 15 6.414 15H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 5H6.28l-.31-1.243A1 1 0 005 3H3z"/><circle cx="6.5" cy="16.5" r="1.5"/><circle cx="15.5" cy="16.5" r="1.5"/></svg>
                        Ir ao carrinho
                    </button>

                    {{-- Pular bebida --}}
                    <button
                        type="button"
                        id="btn-skip"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 px-6 py-3 text-sm font-medium text-gray-600 transition hover:bg-gray-100 active:scale-95 sm:w-auto sm:flex-1"
                    >
                        Pular bebida →
                    </button>
                </div>

                <p class="mt-4 text-center text-xs text-gray-400">
                    Ao ir ao carrinho, você poderá revisar seu pedido antes de finalizar.
                </p>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const cards       = document.querySelectorAll('.beverage-card');
            const hiddenInput = document.getElementById('hidden-beverage-id');
            const btnSkip     = document.getElementById('btn-skip');
            const form        = document.getElementById('beverage-form');

            let selected = null;

            cards.forEach(card => {
                card.addEventListener('click', () => {
                    const val = card.dataset.value;

                    if (selected === val) {
                        // Deselect
                        selected = null;
                        hiddenInput.value = '';
                        resetCard(card);
                    } else {
                        // Deselect previous
                        if (selected) {
                            const prev = document.querySelector(`.beverage-card[data-value="${selected}"]`);
                            if (prev) resetCard(prev);
                        }
                        selected = val;
                        hiddenInput.value = val;
                        selectCard(card);
                    }
                });
            });

            btnSkip.addEventListener('click', () => {
                hiddenInput.value = '';
                form.submit();
            });

            function selectCard(card) {
                card.querySelector('.beverage-card-inner').classList.add('border-red-600', 'bg-red-50');
                card.querySelector('.beverage-card-inner').classList.remove('border-gray-200');
                card.querySelector('.beverage-check').classList.remove('hidden');
                card.querySelector('.beverage-check').classList.add('flex');
            }

            function resetCard(card) {
                card.querySelector('.beverage-card-inner').classList.remove('border-red-600', 'bg-red-50');
                card.querySelector('.beverage-card-inner').classList.add('border-gray-200');
                card.querySelector('.beverage-check').classList.add('hidden');
                card.querySelector('.beverage-check').classList.remove('flex');
            }
        })();
    </script>
    @endpush
</x-app-layout>
