<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Tamanhos de pizza
                </h2>
                <p class="mt-0.5 text-xs text-gray-500">
                    Biblioteca consolidada a partir das pizzas ja cadastradas.
                </p>
            </div>

            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                <a href="{{ route('adm.produtos.index', absolute: false) }}"
                   class="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                    Voltar aos produtos
                </a>
                <a href="{{ route('adm.produtos.create', absolute: false) }}"
                   class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Novo produto
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6">
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Aqui ficam os tamanhos encontrados nas pizzas da unidade atual. Use esta pagina para consultar os tamanhos padrao antes de cadastrar ou revisar produtos.
            </div>

            <div class="mt-4 rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-4 py-4 sm:px-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-base font-semibold text-gray-900">Biblioteca atual</p>
                            <p class="mt-1 text-sm text-gray-500">Cada item mostra preco e metadados do tamanho.</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ $sizes->count() }} tamanho(s)</span>
                    </div>
                </div>

                <div class="p-4 sm:p-5">
                    @if ($sizes->isEmpty())
                        <div class="rounded-md border border-dashed border-gray-300 px-4 py-6 text-sm text-gray-500">
                            Nenhum tamanho de pizza encontrado ainda nesta unidade.
                        </div>
                    @else
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                            @foreach ($sizes as $size)
                                <div class="rounded-lg border border-amber-100 bg-amber-50/50 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-base font-semibold text-gray-900">{{ $size['name'] }}</p>
                                            <p class="mt-1 text-sm font-medium text-amber-900">R$ {{ $size['price'] }}</p>
                                        </div>
                                        <span class="rounded-full bg-white px-2 py-1 text-[11px] font-medium text-gray-600">{{ $size['usage_count'] }} uso(s)</span>
                                    </div>

                                    <div class="mt-3 flex flex-wrap gap-2 text-xs text-gray-600">
                                        @if ($size['slice_count'] !== '')
                                            <span class="rounded-full bg-white px-2.5 py-1">{{ $size['slice_count'] }} fatias</span>
                                        @endif
                                        @if ($size['diameter_cm'] !== '')
                                            <span class="rounded-full bg-white px-2.5 py-1">{{ $size['diameter_cm'] }} cm</span>
                                        @endif
                                        @if ($size['flavors_allowed'] !== '')
                                            <span class="rounded-full bg-white px-2.5 py-1">{{ $size['flavors_allowed'] }} sabores</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
