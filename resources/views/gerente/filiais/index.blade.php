<x-app-layout>


    <div class="py-4">
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-4 lg:px-5">

            @if (session('status'))
                <div class="mb-4 flex items-center gap-2 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    ✅ <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 flex items-center gap-2 rounded-lg bg-red-50 text-red-800 px-4 py-3 border border-red-200">
                    ⚠️ <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg mb-4">
                <div class="p-3">
                    <h3 class="text-sm font-semibold text-gray-900">Cadastrar Filial</h3>
                    <p class="mt-1 text-sm text-gray-500">A filial será criada na organização atual.</p>
                    <p class="mt-1 text-xs text-gray-500">
                        Cada filial usa um link próprio e único.
                        <br>
                        Exemplo de acesso da filial: https://<em>bellamassa</em>.ebdsystems.com
                    </p>

                    @if (! $hqCustomized)
                        <div class="mt-4 flex items-start gap-2 rounded-lg bg-yellow-50 border border-yellow-200 px-4 py-3 text-sm text-yellow-800">
                            ⚠️
                            <span>Defina o slug da Matriz antes de criar filiais. Clique em <strong>Editar</strong> na linha da Matriz abaixo e salve um slug personalizado.</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('gerente.filiais.store') }}" class="mt-4 grid gap-3 sm:grid-cols-3 {{ ! $hqCustomized ? 'opacity-50 pointer-events-none select-none' : '' }}">
                        @csrf

                        <div class="sm:col-span-1">
                            <label for="unit_name" class="block text-sm font-medium text-gray-700">Nome da filial</label>
                            <input
                                id="unit_name"
                                type="text"
                                name="unit_name"
                                value="{{ old('unit_name') }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                        </div>

                        <div class="sm:col-span-1">
                            <label for="unit_slug" class="block text-sm font-medium text-gray-700">Nome da filial no link</label>
                            <div class="mt-1 flex rounded-md shadow-sm">
                                <span class="inline-flex items-center rounded-l-md border border-r-0 border-gray-300 bg-gray-100 px-3 text-sm text-gray-700 select-none">{{ $hqSlug }}</span>
                                <input
                                    id="unit_slug"
                                    type="text"
                                    name="unit_slug"
                                    value="{{ old('unit_slug') }}"
                                    class="w-full min-w-0 flex-1 rounded-none border-gray-300 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                    autocorrect="off"
                                    spellcheck="false"
                                    data-preserve-case
                                    oninput="window.handleBranchSlugInput(this)"
                                >
                                <span class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-100 px-3 text-xs text-gray-700 select-none">.ebdsystems.com</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                <span class="text-gray-700">{{ $hqSlug }}</span><span id="slug-preview-suffix" class="text-gray-900 font-semibold">{{ old('unit_slug', '') }}</span><span class="text-gray-700">.ebdsystems.com</span>
                            </p>
                            <p id="slug-input-feedback" class="mt-1 text-xs text-red-600"></p>
                            <script>
                                window.handleBranchSlugInput = function (input) {
                                    const rawValue = String(input.value || '');
                                    const normalizedValue = rawValue
                                        .normalize('NFD')
                                        .replace(/[\u0300-\u036f]/g, '')
                                        .toLowerCase()
                                        .replace(/[^a-z0-9]/g, '');

                                    const previewSuffix = document.getElementById('slug-preview-suffix');
                                    const feedback = document.getElementById('slug-input-feedback');
                                    const submitButton = document.getElementById('create-branch-submit');
                                    const changed = rawValue !== normalizedValue;

                                    input.value = normalizedValue;

                                    if (previewSuffix) {
                                        previewSuffix.textContent = normalizedValue;
                                    }

                                    if (feedback) {
                                        if (!normalizedValue) {
                                            feedback.textContent = 'Informe o nome da filial no link.';
                                        } else if (changed) {
                                            feedback.textContent = 'Caracteres invalidos foram removidos automaticamente.';
                                        } else {
                                            feedback.textContent = '';
                                        }
                                    }

                                    if (submitButton) {
                                        submitButton.disabled = !normalizedValue;
                                        submitButton.classList.toggle('opacity-50', !normalizedValue);
                                        submitButton.classList.toggle('cursor-not-allowed', !normalizedValue);
                                    }
                                };

                                document.addEventListener('DOMContentLoaded', function () {
                                    const slugInput = document.getElementById('unit_slug');
                                    if (slugInput) {
                                        window.handleBranchSlugInput(slugInput);
                                    }
                                });
                            </script>
                        </div>

                        <div class="sm:col-span-1 flex items-end">
                            <button id="create-branch-submit" class="inline-flex w-full items-center justify-center inline-flex h-8 items-center justify-center rounded bg-green-600 px-2.5 text-xs font-semibold text-white hover:bg-green-700">
                                + Criar Filial
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-0 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500 uppercase">Nome</th>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500 uppercase">Slug</th>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500 uppercase">URL de acesso</th>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($units as $unit)
                                <tr>
                                    <td class="px-2 py-1 text-gray-900">{{ $unit->name }}</td>
                                    <td class="px-2 py-1 text-gray-700">{{ $unit->slug }}</td>
                                    <td class="px-2 py-1 text-gray-700 break-all">
                                        https://{{ $unit->slug }}.ebdsystems.com
                                    </td>
                                    <td class="px-2 py-1">
                                        <span @class([
                                            'text-xs rounded-full px-2 py-1',
                                            'bg-green-50 text-green-700' => $unit->active,
                                            'bg-gray-100 text-gray-700' => ! $unit->active,
                                        ])>
                                            {{ $unit->active ? 'Ativa' : 'Inativa' }}
                                        </span>
                                    </td>
                                    <td class="px-2 py-1">
                                        <div class="flex items-center gap-3">
                                            <button
                                                type="button"
                                                onclick="document.getElementById('modal-edit-{{ $unit->id }}').classList.remove('hidden')"
                                                class="text-xs text-blue-600 hover:underline"
                                            >Editar</button>
                                            @if (! $unit->is_headquarters)
                                                <form method="POST" action="{{ route('gerente.filiais.destroy', $unit) }}" onsubmit="return confirm('Tem certeza que deseja excluir esta filial?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs text-red-600 hover:underline">Excluir</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                {{-- Modal de edição inline --}}
                                <div id="modal-edit-{{ $unit->id }}" class="hidden fixed inset-0 z-50 bg-black/40 px-4">
                                    <div class="flex min-h-full items-center justify-center">
                                    <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow-xl">
                                        <h3 class="text-sm font-semibold text-gray-900 mb-4">
                                            Editar {{ $unit->is_headquarters ? 'Matriz' : 'filial' }}
                                        </h3>
                                        <form
                                            method="POST"
                                            action="{{ route('gerente.filiais.update', $unit) }}"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <div class="mb-3">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Nome da filial</label>
                                                @if ($unit->is_headquarters)
                                                    <input
                                                        type="text"
                                                        name="unit_name"
                                                        value="{{ $unit->name }}"
                                                        class="w-full rounded-md border-gray-200 bg-gray-100 shadow-sm text-sm text-gray-500 cursor-not-allowed"
                                                        disabled
                                                    >
                                                    <p class="mt-1 text-xs text-gray-400">O nome da Matriz não pode ser alterado.</p>
                                                @else
                                                    <input
                                                        type="text"
                                                        name="unit_name"
                                                        value="{{ old('unit_name', $unit->name) }}"
                                                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                                        required
                                                    >
                                                @endif
                                            </div>

                                            <div class="mb-3">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Slug</label>
                                                @if ($unit->is_headquarters)
                                                    <div class="flex rounded-md shadow-sm">
                                                        <input
                                                            type="text"
                                                            name="unit_slug"
                                                            value="{{ old('unit_slug', $unit->slug) }}"
                                                            class="w-full min-w-0 flex-1 rounded-l-md border-gray-300 shadow-sm text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
                                                            required
                                                            autocorrect="off"
                                                            spellcheck="false"
                                                            data-preserve-case
                                                            oninput="this.value=this.value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]/g,'')"
                                                        >
                                                        <span class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-100 px-3 text-xs text-gray-700 select-none">.ebdsystems.com</span>
                                                    </div>
                                                    @if ($unit->slug_customized)
                                                        <p class="mt-1 text-xs text-amber-600">⚠️ O slug só pode ser alterado enquanto não houver filiais. Salvar um novo slug redireciona para o novo domínio.</p>
                                                    @else
                                                        <p class="mt-1 text-xs text-gray-500">Defina o slug da sua Matriz. Após criar filiais, não será possível alterar.</p>
                                                    @endif
                                                @else
                                                    <div class="flex rounded-md shadow-sm">
                                                        <span class="inline-flex items-center rounded-l-md border border-r-0 border-gray-300 bg-gray-100 px-3 text-sm text-gray-700 select-none">{{ $hqSlug }}</span>
                                                        <input
                                                            type="text"
                                                            name="unit_slug"
                                                            value="{{ old('unit_slug', \Illuminate\Support\Str::startsWith($unit->slug, $hqSlug) ? \Illuminate\Support\Str::after($unit->slug, $hqSlug) : $unit->slug) }}"
                                                            class="w-full min-w-0 flex-1 rounded-none border-gray-300 shadow-sm text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
                                                            required
                                                            autocorrect="off"
                                                            spellcheck="false"
                                                            data-preserve-case
                                                            oninput="this.value=this.value.toLowerCase().replace(/[^a-z0-9]/g,'')"
                                                        >
                                                        <span class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-100 px-3 text-xs text-gray-700 select-none">.ebdsystems.com</span>
                                                    </div>
                                                    <p class="mt-1 text-xs text-gray-500">Digite apenas o sufixo. URL final: <span class="font-medium">{{ $unit->slug }}.ebdsystems.com</span></p>
                                                @endif
                                            </div>

                                            <div class="flex justify-end gap-3">
                                                <button
                                                    type="button"
                                                    onclick="document.getElementById('modal-edit-{{ $unit->id }}').classList.add('hidden')"
                                                    class="text-sm text-gray-600 hover:text-gray-800"
                                                >Cancelar</button>
                                                <button
                                                    type="submit"
                                                    class="inline-flex h-8 items-center justify-center rounded bg-green-600 px-2.5 text-xs font-semibold text-white hover:bg-green-700"
                                                >Salvar</button>
                                            </div>
                                        </form>
                                    </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-2 py-4 text-center text-gray-500">Nenhuma filial cadastrada.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
