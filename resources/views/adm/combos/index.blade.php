<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">Combos promocionais</h2>
                <h6 class="mt-0.5 text-[10px] sm:text-xs text-gray-500">resources\views\adm\combos\index.blade.php</h6>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('adm.produtos.index') }}"
                   class="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                    Voltar ao catalogo
                </a>
                     <a href="{{ route('adm.combos.create') }}"
                         class="inline-flex items-center justify-center rounded-md bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700">
                    + Novo combo
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @forelse($combos as $combo)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 px-4 py-3 last:border-b-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-medium text-gray-800 text-sm">{{ $combo->name }}</span>
                                @if($combo->active)
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-semibold text-green-800">Ativo</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-500">Inativo</span>
                                @endif
                            </div>
                            @if($combo->description)
                                <p class="mt-0.5 text-xs text-gray-500 truncate">{{ $combo->description }}</p>
                            @endif
                            <p class="mt-0.5 text-xs text-gray-400">
                                R$ {{ number_format($combo->combo_price, 2, ',', '.') }}
                                @if($combo->combo_compare_price && $combo->combo_compare_price != $combo->combo_price)
                                    <span class="line-through ml-1">R$ {{ number_format($combo->combo_compare_price, 2, ',', '.') }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('adm.combos.edit', $combo) }}"
                               class="rounded-md border px-3 py-1.5 text-sm font-medium hover:bg-gray-50">
                                Editar
                            </a>
                            <form method="POST" action="{{ route('adm.combos.destroy', $combo) }}"
                                  onsubmit="return confirm('Excluir o combo \'{{ addslashes($combo->name) }}\'?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-md border border-red-200 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50">
                                    Excluir
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-gray-500">
                        Nenhum combo cadastrado.
                        <a href="{{ route('adm.combos.create') }}" class="text-gray-800 underline">Criar o primeiro</a>.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
