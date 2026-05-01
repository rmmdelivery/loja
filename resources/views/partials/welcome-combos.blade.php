@foreach($combos as $combo)
    @php
        $comboIndex    = $loop->index;
        $comboItems    = collect($combo['items'] ?? []);
        $productItems  = $comboItems->where('type', 'product')->values();
        $beverageItems = $comboItems->where('type', 'beverage')->values();
        $mainProductItem = $productItems->first();

        $summaryParts = $productItems
            ->map(fn($i) => $i['quantity'] . 'x ' . $i['name'])
            ->merge($beverageItems->map(fn($i) => $i['quantity'] . 'x ' . $i['name']))
            ->implode(', ');

        $totalProducts = (int) $productItems->sum(fn($i) => (int) ($i['quantity'] ?? 0));
        $totalBeverages = (int) $beverageItems->sum(fn($i) => (int) ($i['quantity'] ?? 0));
        $countsLabel = trim(collect([
            $totalProducts > 0 ? $totalProducts . ' lanches' : null,
            $totalBeverages > 0 ? $totalBeverages . ' bebidas' : null,
        ])->filter()->implode(' • '));

        $comboPrice   = (float) ($combo['combo_price'] ?? 0);
        $comboCompare = (float) ($combo['combo_compare_price'] ?? 0);
        $savings      = $comboCompare > $comboPrice ? round($comboCompare - $comboPrice, 2) : 0;
    @endphp

    <article
        class="w-full md:w-[calc(50%-0.375rem)] 2xl:w-[calc(33.333%-0.5rem)] flex-shrink-0 py-1"
        data-combo-card
        data-combo-id="{{ $combo['id'] }}"
        data-combo-name="{{ $combo['name'] }}"
        data-combo-price="{{ $combo['combo_price'] }}"
        data-combo-summary="{{ $combo['description'] ?? '' }}"
        data-combo-image="{{ $combo['main_image_url'] }}"
        data-combo-items='{{ json_encode($comboItems->values()->all(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}'
    >
        <div class="produto flex gap-2 bg-white rounded-xl border border-gray-100 p-4 shadow-sm hover:shadow-md transition">

            {{-- Coluna esquerda: imagem com badge overlay --}}
            <div class="relative shrink-0 w-20 h-20">
                <img
                    src="{{ $mainProductItem['image_url'] ?? $combo['main_image_url'] }}"
                    alt="{{ $mainProductItem['name'] ?? $combo['name'] }}"
                    class="h-20 w-20 object-cover rounded-lg"
                    loading="lazy"
                    onerror="this.onerror=null;this.src='{{ asset('images/todos.png') }}';"
                >
                @if($comboIndex === 0)
                    <div class="absolute top-1.5 left-1.5 z-10 flex items-center gap-0.5 rounded-md bg-orange-600 px-1 py-[2px] text-[9px] font-extrabold text-white shadow-lg ring-1 ring-white/40 leading-none whitespace-nowrap">
                        🔥 Mais pedido
                    </div>
                @endif
            </div>

            {{-- Coluna direita: hierarquia clara --}}
            <div class="flex min-w-0 flex-1 flex-col justify-between">
                <div>
                    {{-- 1. Nome + Preço colados --}}
                    <div class="space-y-0">
                        <h3 class="text-[13px] font-bold text-gray-800 line-clamp-2 leading-tight">{!! str_replace('-', '&#8209;', e($combo['name'])) !!}</h3>
                        <div class="flex items-end gap-2 flex-wrap">
                            <span class="text-3xl font-extrabold text-red-600 leading-none whitespace-nowrap">R$ {{ number_format($comboPrice, 2, ',', '.') }}</span>
                            @if($savings >= 3)
                                <span class="mb-[3px] text-[11px] font-semibold text-green-600 leading-none whitespace-nowrap">Economize R$ {{ number_format($savings, 2, ',', '.') }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- 2. Resumo --}}
                    @if($countsLabel !== '')
                        <p class="mt-3 text-xs font-semibold text-gray-700 tracking-wide">{{ $countsLabel }}</p>
                    @endif

                    {{-- 3. Frase (leve) --}}
                    @if(!empty($combo['description']))
                        <p class="mt-2 text-[11px] leading-snug text-gray-400 line-clamp-2">{{ $combo['description'] }}</p>
                    @endif
                </div>

                <div class="mt-3">
                    <button
                        type="button"
                        class="w-full inline-flex items-center justify-center gap-1 rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-red-700 active:scale-95"
                        data-combo-order
                    >
                        ⚡ Pedir combo
                    </button>
                </div>
            </div>
        </div>
    </article>
@endforeach
