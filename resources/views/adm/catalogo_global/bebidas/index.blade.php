<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Catalogo global de bebidas</h2>
            @if(auth()->user()?->role === 'desenvolvedor')
                <a href="{{ route('adm.catalogo-global.bebidas.create') }}"
                   class="inline-flex items-center rounded-md bg-sky-600 px-3 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                    Nova bebida
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-white shadow-sm">
                <div class="border-b border-sky-100 bg-sky-50 p-4 text-sm text-sky-900">
                    O catálogo global não possui preço. Selecione os itens e clique em cadastrar para enviar ao catálogo da sua empresa.
                    Depois, você define os valores em Produtos > Bebidas.
                </div>

                <form method="GET" class="border-b p-4">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-4 sm:items-center">
                        <input type="text" name="q" value="{{ $q }}" placeholder="Buscar por marca, produto ou codigo"
                               class="w-full rounded-md border-gray-300 sm:col-span-2" />

                        <select name="brand" class="w-full rounded-md border-gray-300">
                            <option value="">Todas as marcas</option>
                            @foreach ($brands as $brandOption)
                                <option value="{{ $brandOption }}" @selected($brand === $brandOption)>{{ $brandOption }}</option>
                            @endforeach
                        </select>

                        <x-primary-button>Buscar</x-primary-button>
                    </div>
                </form>

                <form method="POST" action="{{ route('adm.catalogo-global.bebidas.import') }}">
                    @csrf

                    <div class="border-b p-4">
                        <x-primary-button type="submit">Cadastrar selecionadas no meu catálogo</x-primary-button>
                    </div>

                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Selecionar</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Imagem</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Marca</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Produto</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ML</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Codigo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($items as $item)
                                <tr>
                                    <td class="px-4 py-3 align-top">
                                        <input type="checkbox" name="beverage_ids[]" value="{{ $item->id }}" class="rounded border-gray-300">
                                    </td>
                                    <td class="px-4 py-3">
                                        <img src="{{ $item->cover_url }}"
                                             alt=""
                                             class="h-12 w-12 rounded border object-cover"
                                             onerror="this.onerror=null;this.src='https://picsum.photos/seed/globalbebida/80/80';">
                                    </td>
                                    <td class="px-4 py-3">{{ $item->brand }}</td>
                                    <td class="px-4 py-3">{{ $item->name }}</td>
                                    <td class="px-4 py-3">{{ $item->volume_ml ? $item->volume_ml . ' ml' : '-' }}</td>
                                    <td class="px-4 py-3">{{ $item->package_type ?: '-' }}</td>
                                    <td class="px-4 py-3">{{ $item->barcode ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-gray-500">Nenhuma bebida no catalogo global.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                </form>

                <div class="px-4 py-3">
                    {{ $items->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
