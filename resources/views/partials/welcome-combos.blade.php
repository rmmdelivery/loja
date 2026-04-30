@foreach($combos as $combo)
    <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm" data-combo-card>
        <div class="flex gap-3 p-3">
            <img
                src="{{ $combo['main_image_url'] }}"
                alt="{{ $combo['name'] }}"
                class="h-20 w-20 flex-shrink-0 rounded-xl border border-gray-200 object-cover"
                loading="lazy"
                onerror="this.onerror=null;this.src='{{ asset('images/todos.png') }}';"
            >

            <div class="min-w-0 flex-1">
                <h3 class="truncate text-sm font-extrabold text-gray-900">{{ $combo['name'] }}</h3>
                @if(filled($combo['description']))
                    <p class="mt-0.5 line-clamp-2 text-xs text-gray-500">{{ $combo['description'] }}</p>
                @endif
                @if(filled($combo['summary']))
                    <p class="mt-1 line-clamp-2 text-[11px] text-gray-600">{{ $combo['summary'] }}</p>
                @endif
            </div>
        </div>

        <div class="px-3 pb-2">
            <div class="flex items-center gap-1.5">
                @foreach(collect($combo['thumbnails'] ?? [])->take(4) as $thumb)
                    <img
                        src="{{ $thumb['image_url'] }}"
                        alt="{{ $thumb['name'] }}"
                        class="h-7 w-7 rounded-md border border-gray-200 object-cover"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='{{ asset('images/todos.png') }}';"
                    >
                @endforeach
            </div>
        </div>

        <div class="border-t border-gray-100 px-3 py-3">
            <div class="flex items-end justify-between gap-2">
                <div>
                    @if(!empty($combo['combo_compare_price']))
                        <p class="text-xs text-gray-400 line-through">
                            R$ {{ number_format((float) $combo['combo_compare_price'], 2, ',', '.') }}
                        </p>
                    @endif
                    <p class="text-lg font-black text-gray-900">
                        R$ {{ number_format((float) $combo['combo_price'], 2, ',', '.') }}
                    </p>
                </div>

                <form method="POST" action="{{ route('cart.add-catalog-combo', ['combo' => $combo['id']]) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-green-600 px-3 py-2 text-xs font-extrabold text-white transition hover:bg-green-700" data-add-catalog-combo>
                        Comprar combo
                    </button>
                </form>
            </div>
        </div>
    </article>
@endforeach
