<x-app-layout>
    <x-slot name="header">
        <span class="text-sm font-semibold text-slate-800">Configurações</span>
    </x-slot>

    <x-settings-nav />

    <div class="py-3">
        <div class="mx-auto w-full max-w-5xl px-3 sm:px-4 lg:px-6 space-y-4">
            @if (session('status'))
                <div class="rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Simulador/Preview de Impressão --}}
            <div class="rounded border border-gray-200 bg-white p-3">
                <h3 class="text-sm font-semibold text-gray-900">Simulação de impressão</h3>
                <p class="mt-1 text-sm text-gray-600">Escolha um perfil, ajuste o tamanho com os presets ou personalize, e teste a visualização antes de salvar.</p>

                <form method="GET" class="mt-3 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="sim_profile" class="block text-xs font-medium text-gray-600">Perfil para testar</label>
                            <select id="sim_profile" name="sim_profile" onchange="this.form.submit()" class="mt-1 h-8 w-full rounded border-gray-300 text-sm">
                                @foreach ($profiles as $profileName => $width)
                                    <option value="{{ $profileName }}" @selected(request('sim_profile', $defaultProfile) === $profileName)>{{ $profileName }} ({{ $width }} mm)</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-600">Presets de largura</label>
                            <div class="mt-1 flex flex-wrap gap-1">
                                @foreach ([58, 60, 72, 76, 80, 82] as $preset)
                                    <a href="?sim_profile={{ request('sim_profile', $defaultProfile) }}&sim_width={{ $preset }}"
                                       @class(['inline-flex items-center justify-center inline-flex h-7 items-center px-2 rounded text-xs font-medium cursor-pointer',
                                               'bg-indigo-100 text-indigo-700 border border-indigo-300' => (int) request('sim_width', $profiles[request('sim_profile', $defaultProfile)] ?? 80) === $preset,
                                               'border border-gray-300 text-gray-700 hover:bg-gray-50' => (int) request('sim_width', $profiles[request('sim_profile', $defaultProfile)] ?? 80) !== $preset])>
                                        {{ $preset }} mm
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="sim_width" class="block text-xs font-medium text-gray-600">Largura personalizada (mm)</label>
                            <div class="mt-1 flex gap-2">
                                <input type="number" id="sim_width" name="sim_width" min="48" max="112" step="1"
                                       value="{{ (int) request('sim_width', $profiles[request('sim_profile', $defaultProfile)] ?? 80) }}"
                                       class="flex-1 h-8 rounded border-gray-300 text-sm" />
                                <button type="submit" class="inline-flex h-8 items-center px-2.5 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded text-xs font-medium">Visualizar</button>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Faixa recomendada: 58-80 mm</p>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-600">Salvar esta largura</label>
                            <form method="POST" action="{{ route('gerente.pedidos.print-settings.save') }}" class="mt-1 flex gap-2">
                                @csrf
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="profile_name" value="{{ request('sim_profile', $defaultProfile) }}">
                                <input type="hidden" name="paper_width" value="{{ (int) request('sim_width', $profiles[request('sim_profile', $defaultProfile)] ?? 80) }}">
                                <button type="submit" class="flex-1 inline-flex h-8 items-center justify-center px-2.5 bg-green-600 hover:bg-green-700 text-white rounded text-xs font-medium">
                                    Salvar {{ (int) request('sim_width', $profiles[request('sim_profile', $defaultProfile)] ?? 80) }} mm
                                </button>
                            </form>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Gerenciar Perfis Salvos --}}
            <div class="rounded border border-gray-200 bg-white p-3">
                <h3 class="text-sm font-semibold text-gray-900">Perfis salvos</h3>
                <p class="mt-1 text-sm text-gray-600">Ajuste os tamanhos (mm), marque o perfil padrão e salve.</p>

                <form method="POST" action="{{ route('gerente.pedidos.print-settings.save') }}" class="mt-3 space-y-3">
                    @csrf
                    <input type="hidden" name="action" value="save">

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-left text-gray-500 border-b">
                                <tr>
                                    <th class="px-2 py-1">Perfil</th>
                                    <th class="px-2 py-1">Largura (mm)</th>
                                    <th class="px-2 py-1">Padrão</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach ($profiles as $name => $width)
                                    <tr>
                                        <td class="px-2 py-1 font-medium text-gray-800">{{ $name }}</td>
                                        <td class="px-2 py-1">
                                            <input type="number" min="48" max="112" step="1" name="widths[{{ $name }}]" value="{{ (int) $width }}" class="w-24 h-8 rounded border-gray-300 text-sm" />
                                        </td>
                                        <td class="px-2 py-1">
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

            {{-- Adicionar Novo Perfil --}}
            <div class="rounded border border-gray-200 bg-white p-3">
                <h3 class="text-sm font-semibold text-gray-900">Adicionar perfil de impressora</h3>
                <p class="mt-1 text-sm text-gray-600">Exemplo de nome: caixa_1, cozinha, balcao.</p>

                <form method="POST" action="{{ route('gerente.pedidos.print-settings.save') }}" class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @csrf
                    <input type="hidden" name="action" value="add">

                    <input type="text" name="profile_name" placeholder="Nome do perfil" class="h-8 rounded border-gray-300 text-sm" required>
                    <input type="number" min="48" max="112" step="1" name="paper_width" value="80" class="h-8 rounded border-gray-300 text-sm" required>
                    <x-secondary-button type="submit" class="justify-center">Adicionar perfil</x-secondary-button>
                </form>
            </div>

            <div class="mt-3">
                <a href="{{ route('gerente.pedidos.index') }}" class="inline-flex h-8 items-center justify-center rounded border border-gray-300 px-2.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                    Voltar
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
