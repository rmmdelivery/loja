<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">Gestão de Filiais</h2>
                <p class="mt-0.5 text-[10px] sm:text-xs text-gray-500">resources/views/gerente/filiais/index.blade.php</p>
            </div>
            <a href="{{ route('admin.mercado-pago.index') }}" class="inline-flex items-center rounded-md bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                Mercado Pago
            </a>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-6 lg:px-8">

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
                <div class="p-4 sm:p-5">
                    <h3 class="text-base font-semibold text-gray-900">Cadastrar Filial</h3>
                    <p class="mt-1 text-sm text-gray-500">A filial será criada na organização atual.</p>
                    <p class="mt-1 text-xs text-gray-500">
                        Prefixo fixo da organização: <strong>{{ $organizationSlug }}_</strong>
                        <br>
                        Exemplo de acesso da filial: {{ $tenantScheme }}://{{ $organizationSlug }}_<em>slug-da-filial</em>.{{ $tenantBaseDomain }}{{ $tenantPortSuffix }}/gerente/filiais
                    </p>

                    <form method="POST" action="{{ route('gerente.filiais.store') }}" class="mt-4 grid gap-3 sm:grid-cols-3">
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
                            <label for="unit_slug" class="block text-sm font-medium text-gray-700">Slug da filial</label>
                            <input
                                id="unit_slug"
                                type="text"
                                name="unit_slug"
                                value="{{ old('unit_slug') }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                            <p class="text-xs text-gray-500 mt-1">Use apenas letras minúsculas, números e hífens.</p>
                            <p class="text-xs text-gray-500 mt-1">
                                URL final: {{ $tenantScheme }}://{{ $organizationSlug }}_<em>slug-da-filial</em>.{{ $tenantBaseDomain }}{{ $tenantPortSuffix }}/gerente/filiais
                            </p>
                        </div>

                        <div class="sm:col-span-1 flex items-end">
                            <button class="inline-flex w-full items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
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
                                <th class="px-4 py-3 text-left font-medium text-gray-600 uppercase">Nome</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600 uppercase">Slug</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600 uppercase">URL de acesso</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($units as $unit)
                                <tr>
                                    <td class="px-4 py-3 text-gray-900">{{ $unit->name }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $unit->slug }}</td>
                                    <td class="px-4 py-3 text-gray-700 break-all">
                                        {{ $tenantScheme }}://{{ $organizationSlug }}_{{ $unit->slug }}.{{ $tenantBaseDomain }}{{ $tenantPortSuffix }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span @class([
                                            'text-xs rounded-full px-2 py-1',
                                            'bg-green-50 text-green-700' => $unit->active,
                                            'bg-gray-100 text-gray-700' => ! $unit->active,
                                        ])>
                                            {{ $unit->active ? 'Ativa' : 'Inativa' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-gray-500">Nenhuma filial cadastrada.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
