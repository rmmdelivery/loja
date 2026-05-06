<x-app-layout>

    <div class="py-4">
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

            @if (session('debug_error'))
                <div class="mb-2 rounded border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                    <p class="font-semibold">Diagnóstico do cadastro</p>
                    <pre class="mt-2 whitespace-pre-wrap text-sm font-sans">{{ session('debug_error') }}</pre>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                {{-- Filtros --}}
                <form method="GET" class="px-3 py-2 border-b">
                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                        <input
                            type="text"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Buscar: nome, SKU"
                            class="sm:col-span-2 rounded-md border-gray-300 w-full"
                        />

                        <select name="active" class="rounded-md border-gray-300 w-full">
                            <option value="">Ativo (todos)</option>
                            <option value="1" @selected(request('active') === '1')>Ativos</option>
                            <option value="0" @selected(request('active') === '0')>Inativos</option>
                        </select>

                        <select name="class" class="rounded-md border-gray-300 w-full">
                            <option value="">Classe (todas)</option>
                            @foreach($catalogClasses as $catalogClass)
                                <option value="{{ $catalogClass->slug }}" @selected(($classSlug ?? request('class')) === $catalogClass->slug)>
                                    {{ $catalogClass->name }}
                                </option>
                            @endforeach
                        </select>

                        <div class="flex gap-2">
                            <button type="submit" class="inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-2 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-100">Filtrar</button>
                            <a href="{{ route('adm.produtos.create') }}" class="inline-flex items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-2 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-100">+ Novo</a>
                        </div>
                    </div>

                    {{-- Atalhos de status em telas pequenas (opcional) --}}
                    <div class="mt-3 flex flex-wrap gap-2 sm:hidden">
                        <a href="{{ route('adm.produtos.index', absolute: false) }}" class="text-xs rounded-full border px-3 py-1">Todos</a>
                        <a href="{{ route('adm.produtos.index', ['class' => 'bebidas'], false) }}" class="text-xs rounded-full border px-3 py-1">Bebidas</a>
                        <a href="{{ route('adm.produtos.index', ['active' => '1'], false) }}" class="text-xs rounded-full border px-3 py-1">Ativos</a>
                        <a href="{{ route('adm.produtos.index', ['active' => '0'], false) }}" class="text-xs rounded-full border px-3 py-1">Inativos</a>
                    </div>
                </form>

                {{-- Lista MOBILE (cards) — visível apenas < sm --}}
                <div class="p-3 space-y-2 sm:hidden">
                    @forelse($products as $p)
                        <div class="rounded-lg border border-gray-200 p-3">
                            <div class="flex items-center gap-3">
                                <img
                                    src="{{ $p->cover_url }}"
                                    alt=""
                                    class="h-8 w-8 rounded object-cover border"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='https://picsum.photos/seed/placeholder/96/96';"
                                >
                                <div class="min-w-0">
                                    <div class="font-medium text-gray-900 truncate">{{ $p->name }}</div>
                                    <div class="text-xs text-gray-500 truncate">SKU: {{ $p->sku ?? '-' }}</div>
                                </div>
                            </div>

                            <div class="mt-2 grid grid-cols-1 gap-2 text-xs">
                                <div class="text-right">
                                    @if($p->active)
                                        <span class="inline-flex items-center rounded-full bg-green-50 text-green-700 px-2 py-0.5">ativo</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-gray-100 text-gray-700 px-2 py-0.5">inativo</span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 flex flex-col xs:flex-row gap-2">
                                <a href="{{ route('adm.produtos.edit', $p) }}"
                                   class="w-full xs:w-auto inline-flex justify-center rounded-md border px-3 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-50">
                                    Editar
                                </a>

                                <form action="{{ route('adm.produtos.destroy', $p) }}" method="POST" class="w-full xs:w-auto">
                                    @csrf @method('DELETE')
                                    <button
                                        class="w-full inline-flex justify-center rounded-md border px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                                        data-confirm-message="Remover este produto?"
                                    >
                                        Excluir
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-gray-500 py-4">Nenhum produto.</div>
                    @endforelse
                </div>

                {{-- Tabela DESKTOP — visível apenas ≥ sm --}}
                <div class="p-0 overflow-x-auto hidden sm:block">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                        <tr>
                            <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500 uppercase">Produto</th>
                            <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500 uppercase">Ativo</th>
                            <th class="px-2 py-1"></th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($products as $p)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-2 py-1">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $p->cover_url }}" class="h-8 w-8 rounded object-cover border" alt="" loading="lazy" onerror="this.onerror=null;this.src='https://picsum.photos/seed/placeholder/96/96';">
                                        <div>
                                            <div class="font-medium text-gray-900">{{ $p->name }}</div>
                                            <div class="text-xs text-gray-500">SKU: {{ $p->sku ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-2 py-1 whitespace-nowrap">
                                    @if($p->active)
                                        <span class="text-xs rounded-full bg-green-50 text-green-700 px-2 py-1">ativo</span>
                                    @else
                                        <span class="text-xs rounded-full bg-gray-100 text-gray-700 px-2 py-1">inativo</span>
                                    @endif
                                </td>
                                <td class="px-2 py-1 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('adm.produtos.edit', $p) }}" class="text-indigo-600 hover:text-indigo-800 text-sm">Editar</a>
                                        <form action="{{ route('adm.produtos.destroy', $p) }}" method="POST" class="inline">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:text-red-800 text-sm" data-confirm-message="Remover este produto?">Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-2 py-4 text-center text-gray-500">Nenhum produto.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-2 py-1">
                    {{ $products->withQueryString()->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
