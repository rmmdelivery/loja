<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Configuração de impressão</h2>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-5xl px-3 sm:px-4 lg:px-6 space-y-4">
            @if (session('status'))
                <div class="rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    {{ session('status') }}
                </div>
            @endif

            <div class="rounded-lg border border-gray-200 bg-white p-4 sm:p-6">
                <h3 class="text-base font-semibold text-gray-900">Perfis salvos</h3>
                <p class="mt-1 text-sm text-gray-600">Ajuste os tamanhos (mm), marque o perfil padrão e salve.</p>

                <form method="POST" action="{{ route('gerente.pedidos.print-settings.save') }}" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="action" value="save">

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-left text-gray-500 border-b">
                                <tr>
                                    <th class="py-2 pr-4">Perfil</th>
                                    <th class="py-2 pr-4">Largura (mm)</th>
                                    <th class="py-2 pr-4">Padrão</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach ($profiles as $name => $width)
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-gray-800">{{ $name }}</td>
                                        <td class="py-3 pr-4">
                                            <input type="number" min="48" max="112" step="1" name="widths[{{ $name }}]" value="{{ (int) $width }}" class="w-28 rounded-md border-gray-300 text-sm" />
                                        </td>
                                        <td class="py-3 pr-4">
                                            <label class="inline-flex items-center gap-2">
                                                <input type="radio" name="default_profile" value="{{ $name }}" @checked($defaultProfile === $name)>
                                                <span>Usar por padrão</span>
                                            </label>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <x-primary-button>Salvar configurações</x-primary-button>
                </form>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-4 sm:p-6">
                <h3 class="text-base font-semibold text-gray-900">Adicionar perfil de impressora</h3>
                <p class="mt-1 text-sm text-gray-600">Exemplo de nome: caixa_1, cozinha, balcao.</p>

                <form method="POST" action="{{ route('gerente.pedidos.print-settings.save') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @csrf
                    <input type="hidden" name="action" value="add">

                    <input type="text" name="profile_name" placeholder="Nome do perfil" class="rounded-md border-gray-300 text-sm" required>
                    <input type="number" min="48" max="112" step="1" name="paper_width" value="80" class="rounded-md border-gray-300 text-sm" required>
                    <x-secondary-button type="submit" class="justify-center">Adicionar perfil</x-secondary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
