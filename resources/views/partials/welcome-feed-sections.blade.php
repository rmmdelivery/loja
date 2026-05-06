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
                        data-search-text="{{ trim(implode(' ', array_filter([$section['category_name'], $section['subclass_name'], $item['name'], $item['brand'], $item['package_type'], $item['description']]))) }}"
                    >
                        <img
                            src="{{ $item['cover_url'] }}"
                            srcset="{{ $item['cover_srcset'] }}"
                            sizes="96px"
                            alt="{{ $item['name'] }}"
                            class="w-24 h-24 object-cover rounded-lg"
                            loading="lazy"
                        >

                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-gray-900 line-clamp-2">
                                    {{ $item['name'] }}
                                </h3>
                                <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-sky-700">
                                    Bebida
                                </span>
                            </div>

                            <p class="mt-1 text-xs text-gray-500 line-clamp-2">
                                {{ $item['brand'] }}
                                @if($item['volume_ml'])
                                    • {{ $item['volume_label'] ?? $item['volume_ml'].'ml' }}
                                @endif
                                @if($item['package_type'])
                                    • {{ $item['package_type'] }}
                                @endif
                            </p>

                            @if($item['description'])
                                <p class="text-xs text-gray-500 mt-1 line-clamp-2">
                                    {{ $item['description'] }}
                                </p>
                            @endif

                            <div class="mt-2 flex items-center justify-between">
                                <span class="text-base font-extrabold text-gray-900">
                                    R$ {{ number_format($item['price'], 2, ',', '.') }}
                                </span>

                                <button type="button" data-add-to-cart
                                    class="btn-add inline-flex min-h-12 min-w-32 items-center justify-center gap-2 bg-orange-500 text-white text-sm font-bold px-5 py-3 rounded-lg hover:bg-orange-600 active:scale-95 transition"
                                    data-item-kind="beverage"
                                    data-item-id="{{ $item['id'] }}"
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
                        $productConfig = [
                            'id' => (int) $item['id'],
                            'name' => $item['name'],
                            'description' => $item['description'],
                            'classSlug' => $section['category_slug'] ?? null,
                            'image' => $item['cover_url'] ?: asset('images/todos.png'),
                            'imageSrcset' => $item['cover_srcset'] ?? '',
                            'basePrice' => (float) $item['price'],
                            'defaultDisplayPrice' => (float) $item['default_display_price'],
                            'sizes' => $item['size_options'],
                            'additionals' => $item['additionals'],
                        ];
                    @endphp
                    @if($item['is_visible_on_welcome'])
                    <article
                        class="produto flex gap-3 bg-white rounded-xl border border-gray-100 p-3 shadow-sm hover:shadow-md transition"
                        data-product-card
                        data-category-id="{{ $section['category_id'] }}"
                        data-search-text="{{ trim(implode(' ', array_filter([$section['category_name'], $section['subclass_name'], $item['name'], $item['description']]))) }}"
                    >
                        <img
                            src="{{ $item['cover_url'] ?: asset('images/todos.png') }}"
                            srcset="{{ $item['cover_srcset'] ?? '' }}"
                            sizes="96px"
                            alt="{{ $item['name'] }}"
                            class="w-24 h-24 object-cover rounded-lg"
                            loading="lazy"
                        >

                        <div class="flex-1 min-w-0">
                            <h3 class="text-sm font-bold text-gray-900 line-clamp-2">
                                {{ $item['name'] }}
                            </h3>

                            @if($item['description'])
                                <p class="text-xs text-gray-500 mt-1 line-clamp-2">
                                    {{ $item['description'] }}
                                </p>
                            @endif

                            <div class="mt-2 flex items-center justify-between">
                                <span
                                    class="text-base font-extrabold text-gray-900"
                                    data-price-display
                                    data-default-price-label="{{ $item['has_multiple_prices'] ? 'A partir de ' : '' }}R$ {{ number_format($item['default_display_price'], 2, ',', '.') }}">
                                    {{ $item['has_multiple_prices'] ? 'A partir de ' : '' }}R$ {{ number_format($item['default_display_price'], 2, ',', '.') }}
                                </span>

                                <button type="button" data-add-to-cart
                                    class="btn-add inline-flex min-h-12 min-w-32 items-center justify-center gap-2 bg-orange-500 text-white text-sm font-bold px-5 py-3 rounded-lg hover:bg-orange-600 active:scale-95 transition"
                                    data-item-kind="product"
                                    data-item-id="{{ $item['id'] }}"
                                    data-quantity="0"
                                    data-selected="false"
                                    data-product-config='{{ json_encode($productConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}'
                                    aria-pressed="false">
                                    🛒 Levar +
                                </button>
                            </div>

                            <button
                                type="button"
                                class="mt-2 hidden items-center gap-2 text-xs font-semibold text-orange-600"
                                data-selected-summary>
                            </button>
                        </div>
                    </article>
                    @endif
                @endif
            @endforeach
        </div>
    </section>
@endforeach
