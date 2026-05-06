<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <h2 class="truncate text-base font-semibold leading-tight text-gray-800">
                    Bebidas
                </h2>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('adm.catalogo-global.bebidas.index') }}"
                   class="inline-flex h-8 items-center justify-center rounded border border-sky-300 bg-sky-50 px-2.5 text-xs font-medium text-sky-800 hover:bg-sky-100">
                    Catálogo SaaS
                </a>

                @if(auth()->user()?->hasRole('desenvolvedor'))
                    <a href="{{ route('adm.catalogo-global.bebidas.create') }}"
                       class="inline-flex h-8 items-center justify-center rounded bg-emerald-600 px-2.5 text-xs font-medium text-white hover:bg-emerald-700">
                        Nova bebida SaaS
                    </a>
                @endif

                <a href="{{ route('adm.bebidas.create') }}"
                   class="inline-flex h-8 items-center justify-center rounded border border-amber-300 bg-amber-50 px-2.5 text-xs font-medium text-amber-900 hover:bg-amber-100">
                    Nova bebida
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-2">
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-4 lg:px-5">

            @if (session('success') || session('status'))
                <div class="mb-2 rounded border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-800">
                    {{ session('success') ?? session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-2 rounded border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="overflow-hidden rounded-md border border-gray-200 bg-white">

                <div class="border-b border-gray-200 px-3 py-2">
                    <form method="GET" class="flex flex-wrap items-center gap-2">

                        <input
                            type="text"
                            name="q"
                            value="{{ $q }}"
                            placeholder="Buscar marca, sabor ou SKU"
                            class="h-8 w-52 rounded border-gray-300 px-2 text-sm"
                        />

                        <select
                            name="active"
                            class="h-8 rounded border-gray-300 px-2 text-sm"
                        >
                            <option value="">Todos</option>
                            <option value="1" @selected($active === '1')>Ativo</option>
                            <option value="0" @selected($active === '0')>Inativo</option>
                        </select>

                        <button
                            type="submit"
                            class="inline-flex h-8 items-center justify-center rounded border border-amber-300 bg-amber-50 px-2.5 text-xs font-medium text-amber-900 hover:bg-amber-100"
                        >
                            Filtrar
                        </button>

                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">

                        <thead class="bg-gray-50">
                            <tr>
                                <th class="w-12 px-2 py-1 text-left text-[11px] font-medium text-gray-500">
                                    Img
                                </th>

                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">
                                    Marca
                                </th>

                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">
                                    Sabor
                                </th>

                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">
                                    SKU
                                </th>

                                <th class="w-16 px-2 py-1 text-left text-[11px] font-medium text-gray-500">
                                    Volume
                                </th>

                                <th class="w-20 px-2 py-1 text-left text-[11px] font-medium text-gray-500">
                                    Tipo
                                </th>

                                <th class="w-24 px-2 py-1 text-right text-[11px] font-medium text-gray-500">
                                    Preço
                                </th>

                                <th class="w-20 px-2 py-1 text-center text-[11px] font-medium text-gray-500">
                                    Status
                                </th>

                                <th class="w-16 px-2 py-1 text-center text-[11px] font-medium text-gray-500">
                                    Ações
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($beverages as $beverage)

                                <tr class="hover:bg-gray-50">

                                    <td class="px-2 py-1">
                                        <img
                                            src="{{ $beverage->cover_url }}"
                                            alt=""
                                            class="h-7 w-7 rounded object-cover"
                                        >
                                    </td>

                                    <td class="truncate px-2 py-1 text-xs text-gray-900">
                                        {{ $beverage->brand }}
                                    </td>

                                    <td class="truncate px-2 py-1 text-xs text-gray-900">
                                        {{ $beverage->name }}
                                    </td>

                                    <td class="truncate px-2 py-1 text-xs text-gray-500">
                                        {{ $beverage->sku ?: '—' }}
                                    </td>

                                    <td class="px-2 py-1 text-xs text-gray-500">
                                        {{ $beverage->volume_label ?: '—' }}
                                    </td>

                                    <td class="px-2 py-1 text-xs text-gray-500">
                                        {{ $beverage->package_type ?: '—' }}
                                    </td>

                                    <td class="px-2 py-1 text-right text-xs font-medium text-gray-900">
                                        R$ {{ number_format($beverage->price, 2, ',', '.') }}
                                    </td>

                                    <td class="px-2 py-1 text-center">
                                        @if ($beverage->active)
                                            <span class="inline-flex rounded-full bg-green-100 px-1.5 py-0.5 text-[10px] font-medium text-green-800">
                                                Ativo
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-600">
                                                Inativo
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-2 py-1 text-center">
                                        <a
                                            href="{{ route('adm.bebidas.edit', $beverage) }}"
                                            class="text-xs text-indigo-600 hover:text-indigo-900"
                                        >
                                            Editar
                                        </a>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="9" class="px-3 py-6 text-center text-sm text-gray-500">
                                        Nenhuma bebida encontrada.
                                    </td>
                                </tr>

                            @endforelse
                        </tbody>

                    </table>
                </div>

                <div class="border-t border-gray-200 bg-white px-3 py-2">
                    {{ $beverages->links() }}
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
