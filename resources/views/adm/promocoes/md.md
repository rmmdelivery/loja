

ficou muito confuso.

a view deve mostrar
Nome do combo
Ordem
Descricao
inicio e fim pode excuir
Preco de referencia (R$) somatória total dos itens selecionados
Ativo na vitrine



apenas 2 cards, um para produto e outro para bebidas
cada card pode ter mais de um select








                        <div>
                            <h3 class="font-semibold text-gray-800">Produto em promocao</h3>
                            <p class="text-xs text-gray-500 mb-2">Selecione exatamente um produto.</p>
                            <x-input-error :messages="$errors->get('product_id')" class="mb-2" />
                            <div class="max-h-96 overflow-auto rounded-lg border p-2 space-y-2">
                                @forelse($products as $p)
                                    <label class="flex items-center gap-2 rounded border border-gray-200 p-2">
                                        <input
                                            type="radio"
                                            name="product_id"
                                            value="{{ $p->id }}"
                                            class="border-gray-300"
                                            data-promotion-product
                                            data-base-price="{{ number_format((float) $p->price, 2, '.', '') }}"
                                            data-price="{{ number_format((float) $p->price, 2, '.', '') }}"
                                                    data-product-name="{{ $p->name }}"
                                            data-price-options='@json($p->sizes->map(static fn ($size) => ["slug" => (string) $size->slug, "name" => (string) $size->name, "price" => (float) $size->price])->values())'
                                            @checked($selectedProductId === (int) $p->id)
                                        >
                                        <img src="{{ $p->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border">
                                        <span class="text-sm text-gray-700" data-product-price-label>
                                            {{ $p->name }} - R$ {{ number_format($p->price, 2, ',', '.') }}
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-sm text-gray-500 p-2">Nenhum produto ativo para selecionar.</p>
                                @endforelse
                            </div>

                        </div>

                        <div>
                            <h3 class="font-semibold text-gray-800">Bebida em promocao</h3>
                            <p class="text-xs text-gray-500 mb-2">Selecione exatamente uma bebida.</p>
                            <x-input-error :messages="$errors->get('beverage_id')" class="mb-2" />
                            <div class="max-h-96 overflow-auto rounded-lg border p-2 space-y-2">
                                @forelse($beverages as $b)
                                    <label class="flex items-center gap-2 rounded border border-gray-200 p-2">
                                        <input
                                            type="radio"
                                            name="beverage_id"
                                            value="{{ $b->id }}"
                                            class="border-gray-300"
                                            data-promotion-beverage
                                            data-price="{{ number_format((float) $b->price, 2, '.', '') }}"
                                            data-beverage-name="{{ $b->name }}"
                                            data-volume-ml="{{ $b->volume_ml }}"
                                            @checked($selectedBeverageId === (int) $b->id)
                                        >
                                        <img src="{{ $b->cover_url }}" alt="" class="h-10 w-10 rounded object-cover border">
                                        <span class="text-sm text-gray-700">{{ $b->brand }} {{ $b->name }} - R$ {{ number_format($b->price, 2, ',', '.') }}</span>
                                    </label>
                                @empty
                                    <p class="text-sm text-gray-500 p-2">Nenhuma bebida ativa para selecionar.</p>
                                @endforelse
                            </div>
                        </div>
