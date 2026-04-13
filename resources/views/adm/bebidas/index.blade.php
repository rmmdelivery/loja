<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">Bebidas</h2>
                <h6 class="mt-0.5 text-[10px] sm:text-xs text-gray-500">resources\views\adm\bebidas\index.blade.php</h6>
            </div>

            <div class="w-full sm:w-auto">
                <div class="flex flex-col sm:flex-row gap-2">
                    <a href="{{ route('adm.catalogo-global.bebidas.index') }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border border-sky-300 bg-sky-50 px-3 py-2 text-sm font-semibold text-sky-800 hover:bg-sky-100">
                        Catálogo SaaS
                    </a>
                    @if(auth()->user()?->hasRole('desenvolvedor'))
                        <a href="{{ route('adm.catalogo-global.bebidas.create') }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center rounded-md bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                            Nova bebida SaaS
                        </a>
                    @endif
                    <a href="{{ route('adm.bebidas.create') }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center rounded-md bg-sky-600 px-3 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                        Nova bebida
                    </a>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-6 lg:px-8">
            @if (session('success') || session('status'))
                <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    {{ session('success') ?? session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-lg bg-red-50 text-red-800 px-4 py-3 border border-red-200">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="border-b border-gray-200 p-4">
                    <form method="GET" class="grid grid-cols-1 gap-2 sm:grid-cols-5 sm:items-center">
                        <input type="text" name="q" value="{{ $q }}" placeholder="Buscar marca, sabor ou SKU"
                               class="w-full rounded-md border-gray-300" />

                        <select name="active" class="w-full rounded-md border-gray-300">
                            <option value="">Todos</option>
                            <option value="1" @selected($active === '1')>Ativo</option>
                            <option value="0" @selected($active === '0')>Inativo</option>
                        </select>

                        <button type="submit" class="rounded-md bg-gray-100 px-3 py-2 text-sm font-medium hover:bg-gray-200">
                            Filtrar
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Imagem</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Marca</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sabor</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">SKU</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Volume</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Preço</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($beverages as $beverage)
                                <tr>
                                    <td class="px-4 py-3">
                                        <img src="{{ $beverage->cover_url }}" alt="" class="h-10 w-10 rounded object-cover">
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $beverage->brand }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $beverage->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $beverage->sku ?: '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $beverage->volume_ml ? $beverage->volume_ml . ' ml' : '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $beverage->package_type ?: '—' }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-medium text-gray-900">R$ {{ number_format($beverage->price, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($beverage->active)
                                            <span class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800">
                                                Ativo
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-800">
                                                Inativo
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center text-sm">
                                        <a href="{{ route('adm.bebidas.edit', $beverage) }}" class="text-indigo-600 hover:text-indigo-900">
                                            Editar
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-10 text-center text-gray-500">
                                        Nenhuma bebida encontrada.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-200 bg-white px-4 py-4">
                    {{ $beverages->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
