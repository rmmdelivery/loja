<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">SaaS por organização</h2>
                <p class="text-sm text-gray-500">Somente o desenvolvedor pode definir a porcentagem cobrada de cada organização.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-2">
        <div class="mx-auto max-w-7xl px-3 space-y-3">
            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="rounded border border-gray-200 bg-white p-3">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Comissão padrão do SaaS</p>
                        <p class="mt-2 text-sm font-semibold text-gray-900">{{ number_format($defaultCommission, 2, ',', '.') }}%</p>
                        <p class="mt-2 text-sm text-gray-500">Usada quando a organização não tem porcentagem própria configurada.</p>
                    </div>

                    <form method="POST" action="{{ route('adm.saas.organizations.commission.default') }}" class="grid gap-3 sm:grid-cols-[220px_auto] sm:items-end">
                        @csrf
                        <div>
                            <label for="default_commission_percentage" class="block text-sm font-medium text-gray-700">Padrão global</label>
                            <input id="default_commission_percentage" name="default_commission_percentage" type="number" min="0" max="100" step="0.01" value="{{ old('default_commission_percentage', number_format($defaultCommission, 2, '.', '')) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm" required>
                        </div>
                        <button class="inline-flex h-8 items-center justify-center rounded bg-green-600 px-2.5 text-xs font-semibold text-white hover:bg-green-700">Salvar padrão</button>
                    </form>
                </div>
            </div>

            <div class="rounded border border-gray-200 bg-white p-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Organizações</h3>
                        <p class="mt-1 text-sm text-gray-500">Alterar a porcentagem da organização reflete automaticamente em todas as filiais.</p>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Organização</th>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Filiais</th>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Recebimento</th>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Teste grátis (30 dias)</th>
                                <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Comissão SaaS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($organizations as $organization)
                                @php
                                    $hq = $organization->headquarters();
                                    $trialExpired = $hq?->isTrialExpired() ?? false;
                                    $trialRemainingDays = $hq?->trialRemainingDays() ?? 0;
                                @endphp
                                <tr>
                                    <td class="px-2 py-1 align-top">
                                        <div class="font-medium text-gray-900">{{ $organization->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $hq?->slug ?? '—' }}</div>
                                    </td>
                                    <td class="px-2 py-1 align-top text-gray-600">
                                        <div>Total: {{ $organization->units_count }}</div>
                                        <div class="text-xs text-gray-500">Filiais extras: {{ $organization->branches_count }}</div>
                                    </td>
                                    <td class="px-2 py-1 align-top text-gray-600">
                                        {{ $organization->getMercadoPagoReceivingModeLabelAttribute() }}
                                    </td>
                                    <td class="px-2 py-1 align-top text-gray-600">
                                        @if ($hq?->trial_ends_at)
                                            <div class="text-sm font-medium text-gray-900">Expira em {{ $hq->trial_ends_at->format('d/m/Y H:i') }}</div>
                                            @if ($trialExpired)
                                                <span class="mt-1 inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Teste expirado</span>
                                            @else
                                                <span class="mt-1 inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">Faltam {{ $trialRemainingDays }} {{ $trialRemainingDays === 1 ? 'dia' : 'dias' }}</span>
                                            @endif
                                            <div class="mt-1 text-xs text-gray-500">Cadastro: {{ $organization->created_at?->format('d/m/Y H:i') }}</div>
                                        @else
                                            <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">Sem data de cadastro</span>
                                        @endif
                                    </td>
                                    <td class="px-2 py-1 align-top">
                                        <form method="POST" action="{{ route('adm.saas.organizations.commission.update', $organization) }}" class="grid gap-3 sm:grid-cols-[220px_auto] sm:items-end">
                                            @csrf
                                            <div>
                                                <label for="organization_commission_percentage_{{ $organization->id }}" class="block text-sm font-medium text-gray-700">Comissão</label>
                                                <input id="organization_commission_percentage_{{ $organization->id }}" name="organization_commission_percentage" type="number" min="0" max="100" step="0.01" value="{{ old('organization_commission_percentage', $organization->saas_commission_percentage !== null ? number_format($organization->saas_commission_percentage, 2, '.', '') : '') }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm" placeholder="Herdar padrão global">
                                            </div>
                                            <button class="inline-flex h-8 items-center justify-center rounded bg-green-600 px-2.5 text-xs font-semibold text-white hover:bg-green-700">Salvar</button>
                                        </form>
                                        <p class="mt-2 text-xs text-gray-500">
                                            @if ($organization->saas_commission_percentage !== null)
                                                Valor atual: {{ number_format($organization->saas_commission_percentage, 2, ',', '.') }}%
                                            @else
                                                Herdando {{ number_format($defaultCommission, 2, ',', '.') }}%
                                            @endif
                                        </p>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-2 py-4 text-center text-gray-500">Nenhuma organização cadastrada.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
