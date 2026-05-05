{{-- resources/views/gerente/usuarios/index.blade.php --}}
<x-app-layout>


    <div class="py-4">
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-6 lg:px-8">

            {{-- Alertas --}}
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

            {{-- Cadastro interno de usuário (nasce como inativo) --}}
            <div class="bg-white shadow-sm sm:rounded-lg mb-4">
                <div class="p-4 sm:p-5">
                    <h3 class="text-base font-semibold text-gray-900">Cadastrar Usuário Interno</h3>
                    <p class="mt-1 text-sm text-gray-500">Novo usuário será criado com status Inativo no tenant atual.</p>
                    <p class="mt-1 text-xs text-gray-500">Senha inicial sera o CPF informado. No primeiro login, o sistema exigira a troca da senha.</p>

                    <form method="POST" action="{{ route('gerente.usuarios.store') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5" id="internal-user-form">
                        @csrf

                        <div class="sm:col-span-1">
                            <label for="internal_name" class="block text-sm font-medium text-gray-700">Nome</label>
                            <input
                                id="internal_name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                        </div>

                        <div class="sm:col-span-1">
                            <label for="internal_email" class="block text-sm font-medium text-gray-700">E-mail</label>
                            <input
                                id="internal_email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                        </div>

                        <div class="sm:col-span-1">
                            <label for="internal_cpf_cnpj" class="block text-sm font-medium text-gray-700">CPF</label>
                            <input
                                id="internal_cpf_cnpj"
                                type="text"
                                name="cpf_cnpj"
                                value="{{ old('cpf_cnpj') }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                                maxlength="18"
                                inputmode="numeric"
                            >
                        </div>

                        <div class="sm:col-span-2 lg:col-span-2 flex items-end justify-end">
                            <button class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 sm:w-auto">
                                + Criar Usuário
                            </button>
                        </div>
                    </form>

                    <script>
                        (() => {
                            const form = document.getElementById('internal-user-form');
                            const field = document.getElementById('internal_cpf_cnpj');
                            if (!form || !field) return;

                            const onlyDigits = (value) => value.replace(/\D+/g, '');
                            const formatCpf = (digits) => digits
                                .replace(/(\d{3})(\d)/, '$1.$2')
                                .replace(/(\d{3})(\d)/, '$1.$2')
                                .replace(/(\d{3})(\d{1,2})$/, '$1-$2');

                            const validCpf = (cpf) => {
                                if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;
                                for (let t = 9; t < 11; t++) {
                                    let sum = 0;
                                    for (let c = 0; c < t; c++) sum += Number(cpf[c]) * ((t + 1) - c);
                                    const digit = ((10 * sum) % 11) % 10;
                                    if (Number(cpf[t]) !== digit) return false;
                                }
                                return true;
                            };

                            const validate = () => {
                                const digits = onlyDigits(field.value);
                                if (digits.length === 11 && validCpf(digits)) {
                                    field.setCustomValidity('');
                                    return true;
                                }

                                field.setCustomValidity('Informe um CPF valido.');
                                return false;
                            };

                            field.addEventListener('input', () => {
                                const digits = onlyDigits(field.value).slice(0, 11);
                                field.value = formatCpf(digits);
                                field.setCustomValidity('');
                            });

                            form.addEventListener('submit', (event) => {
                                if (!validate()) {
                                    event.preventDefault();
                                    field.reportValidity();
                                }
                            });
                        })();
                    </script>
                </div>
            </div>

            {{-- Filtros --}}
            <div class="bg-white shadow-sm sm:rounded-lg mb-4">
                <div class="p-4 sm:p-5">
                    <form method="GET" action="{{ route('gerente.usuarios.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                        <div class="sm:col-span-3">
                            <label for="q" class="block text-sm font-medium text-gray-700">Buscar</label>
                            <input
                                id="q"
                                type="text"
                                name="q"
                                value="{{ $filters['q'] }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Nome ou e-mail"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="role" class="block text-sm font-medium text-gray-700">Papel</label>
                            <select
                                id="role"
                                name="role"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Todos</option>
                                <option value="cliente" @selected($filters['role']==='cliente')>Inativo</option>
                                <option value="adm" @selected($filters['role']==='adm')>Administrador</option>
                                <option value="gerente" @selected($filters['role']==='gerente')>Gerente</option>
                                <option value="producao" @selected($filters['role']==='producao')>Produção</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 flex items-end">
                            <button
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 lg:w-auto">
                                🔍 Filtrar
                            </button>
                        </div>

                        {{-- Atalhos no mobile (opcional) --}}
                        <div class="col-span-full sm:hidden">
                            <div class="mt-1 flex flex-wrap gap-2">
                                <a href="{{ route('gerente.usuarios.index') }}" class="text-xs rounded-full border px-3 py-1">Todos</a>
                                <a href="{{ route('gerente.usuarios.index', ['role' => 'cliente']) }}" class="text-xs rounded-full border px-3 py-1">Inativos</a>
                                <a href="{{ route('gerente.usuarios.index', ['role' => 'adm']) }}" class="text-xs rounded-full border px-3 py-1">Administradores</a>
                                <a href="{{ route('gerente.usuarios.index', ['role' => 'gerente']) }}" class="text-xs rounded-full border px-3 py-1">Gerentes</a>
                                <a href="{{ route('gerente.usuarios.index', ['role' => 'producao']) }}" class="text-xs rounded-full border px-3 py-1">Produção</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- LISTA MOBILE (CARDS) — visível < sm --}}
            <div class="sm:hidden space-y-3">
                @forelse ($users as $u)
                    <div class="rounded-lg border border-gray-200 bg-white p-3">
                        {{-- Cabeçalho: nome + badge --}}
                        <div class="flex items-center justify-between gap-2 min-w-0">
                            <div class="min-w-0">
                                <div class="font-medium text-gray-900 truncate">{{ $u->name }}</div>
                                <div class="text-[11px] text-gray-400 truncate">{{ $u->email }} · #{{ $u->id }}</div>
                            </div>
                            <span @class([
                                'shrink-0 text-[11px] rounded-full px-2 py-0.5 font-medium',
                                'bg-gray-100 text-gray-600' => $u->role === 'cliente',
                                'bg-amber-50 text-amber-700' => $u->role === 'adm',
                                'bg-indigo-50 text-indigo-700' => $u->role === 'gerente',
                                'bg-cyan-50 text-cyan-700' => $u->role === 'producao',
                            ])>
                                {{ $u->is_owner ? 'Gerente' : ($u->role === 'adm' ? 'Administrador' : ($u->role === 'gerente' ? 'Gerente' : ($u->role === 'producao' ? 'Produção' : 'Inativo'))) }}
                            </span>
                        </div>

                        @if (! $u->is_owner)
                            {{-- Ações em linha única --}}
                            <div class="mt-2 flex items-center gap-1.5">
                                <form method="POST" action="{{ route('gerente.usuarios.update', $u) }}" class="flex items-center gap-1.5 flex-1 min-w-0">
                                    @csrf @method('PATCH')
                                    <select
                                        name="role"
                                        class="flex-1 min-w-0 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-1.5"
                                    >
                                        <option value="cliente" @selected($u->role === 'cliente') @if(auth()->id() === $u->id) disabled @endif>Inativo</option>
                                        <option value="adm" @selected($u->role === 'adm') @if(auth()->id() === $u->id) disabled @endif>Administrador</option>
                                        <option value="gerente" @selected($u->role === 'gerente')>Gerente</option>
                                        <option value="producao" @selected($u->role === 'producao') @if(auth()->id() === $u->id) disabled @endif>Produção</option>
                                    </select>
                                    <button type="submit" title="Salvar papel"
                                        class="shrink-0 inline-flex items-center justify-center rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        Salvar
                                    </button>
                                </form>

                                @if(auth()->id() !== $u->id || auth()->user()?->role === 'desenvolvedor')
                                    <form method="POST" action="{{ route('gerente.usuarios.destroy', $u) }}" onsubmit="return confirm('Deseja realmente excluir este usuário?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Excluir usuário"
                                            class="shrink-0 inline-flex items-center justify-center rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-rose-600 hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-400">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                                            </svg>
                                            <span class="sr-only">Excluir</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <p class="mt-2 text-xs text-amber-700">bloqueado para edição nesta tela.</p>
                        @endif
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-gray-300 bg-white p-6 text-center text-gray-500">
                        Nenhum usuário encontrado.
                    </div>
                @endforelse

                <div class="pt-2 flex justify-center">
                    {{ $users->withQueryString()->links() }}
                </div>
            </div>

            {{-- TABELA DESKTOP — visível ≥ sm --}}
            <div class="hidden sm:block">
                <div class="bg-white shadow-sm sm:rounded-lg">
                    <div class="p-0 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600 uppercase tracking-wide">Nome</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600 uppercase tracking-wide">E-mail</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600 uppercase tracking-wide">Papel</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600 uppercase tracking-wide">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($users as $u)
                                    <tr class="align-middle">
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-900 truncate max-w-[220px]">{{ $u->name }}</div>
                                            <div class="text-xs text-gray-400">#{{ $u->id }}</div>
                                        </td>

                                        <td class="px-4 py-3 text-gray-600 max-w-[240px] truncate">{{ $u->email }}</td>

                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span @class([
                                                'text-xs rounded-full px-2 py-1 font-medium',
                                                'bg-gray-100 text-gray-600' => $u->role === 'cliente',
                                                'bg-amber-50 text-amber-700' => $u->role === 'adm',
                                                'bg-indigo-50 text-indigo-700' => $u->role === 'gerente',
                                                'bg-cyan-50 text-cyan-700' => $u->role === 'producao',
                                            ])>
                                                {{ $u->is_owner ? 'Gerente' : ($u->role === 'adm' ? 'Administrador' : ($u->role === 'gerente' ? 'Gerente' : ($u->role === 'producao' ? 'Produção' : 'Inativo'))) }}
                                            </span>
                                        </td>

                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if (! $u->is_owner)
                                                <div class="flex items-center gap-1.5">
                                                    <form method="POST" action="{{ route('gerente.usuarios.update', $u) }}" class="flex items-center gap-1.5">
                                                        @csrf @method('PATCH')
                                                        <select
                                                            name="role"
                                                            class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-1.5"
                                                        >
                                                            <option value="cliente" @selected($u->role === 'cliente') @if(auth()->id() === $u->id) disabled @endif>Inativo</option>
                                                            <option value="adm" @selected($u->role === 'adm') @if(auth()->id() === $u->id) disabled @endif>Administrador</option>
                                                            <option value="gerente" @selected($u->role === 'gerente')>Gerente</option>
                                                            <option value="producao" @selected($u->role === 'producao') @if(auth()->id() === $u->id) disabled @endif>Produção</option>
                                                        </select>
                                                        <button type="submit" title="Salvar papel"
                                                            class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                            Salvar
                                                        </button>
                                                    </form>

                                                    @if(auth()->id() !== $u->id || auth()->user()?->role === 'desenvolvedor')
                                                        <form method="POST" action="{{ route('gerente.usuarios.destroy', $u) }}" onsubmit="return confirm('Deseja realmente excluir este usuário?');">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" title="Excluir usuário"
                                                                class="inline-flex items-center justify-center rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-rose-600 hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-400">
                                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true">
                                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                                                                </svg>
                                                                <span class="sr-only">Excluir</span>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs text-amber-700">bloqueado para edição.</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-10 text-center text-gray-500">
                                            Nenhum usuário encontrado.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Paginação --}}
                    <div class="px-4 py-4 flex justify-center">
                        {{ $users->withQueryString()->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
