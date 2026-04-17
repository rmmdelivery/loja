<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Integração Mercado Pago</h2>
                <p class="text-sm text-gray-500">Conecte a conta da organização ou uma conta própria para cada filial.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('success') || session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                    {{ session('success') ?? session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @unless ($oauthReady)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900">
                    O PIX pode funcionar com access token fixo, mas o botão de conectar organização/filial exige OAuth configurado com CLIENT_ID, CLIENT_SECRET e uma REDIRECT_URI HTTPS central.
                </div>
            @endunless

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-1 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Organização</p>
                            <h3 class="mt-1 text-lg font-semibold text-gray-900">{{ $organization->name }}</h3>
                            <p class="text-sm text-gray-500">Slug: {{ $organization->slug }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $organization->isMercadoPagoConnected() ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ $organization->isMercadoPagoConnected() ? 'Conectada' : 'Não conectada' }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">
                        <p>Quando a organização estiver conectada, as filiais sem conta própria usam esse mesmo token.</p>
                        @if ($organization->mercado_pago_connected_at)
                            <p>Conectada em {{ $organization->mercado_pago_connected_at->format('d/m/Y H:i') }}.</p>
                        @endif
                    </div>

                    <div class="mt-5 flex flex-wrap gap-3">
                        @if ($organization->isMercadoPagoConnected())
                            <form method="POST" action="{{ route('admin.mercado-pago.organization.disconnect') }}">
                                @csrf
                                <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                                    Desconectar organização
                                </button>
                            </form>
                        @elseif (! $oauthReady)
                            <button type="button" class="cursor-not-allowed rounded-lg bg-gray-300 px-4 py-2 text-sm font-semibold text-gray-700" title="Configure o OAuth do Mercado Pago para habilitar esta ação.">
                                Conectar organização
                            </button>
                        @else
                            <a href="{{ route('admin.mercado-pago.organization.authorize') }}" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                                Conectar organização
                            </a>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">Filiais</h3>
                    <p class="mt-1 text-sm text-gray-500">Cada filial pode herdar a conta da organização ou usar uma conta própria.</p>

                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Filial</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Origem</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($units as $unit)
                                    @php
                                        $usesOwnAccount = $unit->isMercadoPagoConnected();
                                        $inheritsOrganization = ! $usesOwnAccount && $organization->isMercadoPagoConnected();
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-900">{{ $unit->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $unit->slug }}{{ $unit->is_headquarters ? ' • Matriz' : '' }}</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ ($usesOwnAccount || $inheritsOrganization) ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ ($usesOwnAccount || $inheritsOrganization) ? 'Pronta para cobrar' : 'Pendente' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">
                                            @if ($usesOwnAccount)
                                                Conta própria da filial
                                            @elseif ($inheritsOrganization)
                                                Herdando conta da organização
                                            @else
                                                Sem conexão
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-2">
                                                @if ($usesOwnAccount)
                                                    <form method="POST" action="{{ route('admin.mercado-pago.disconnect', $unit) }}">
                                                        @csrf
                                                        <button class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">
                                                            Desconectar filial
                                                        </button>
                                                    </form>
                                                @elseif (! $oauthReady)
                                                    <button type="button" class="cursor-not-allowed rounded-lg bg-gray-300 px-3 py-2 text-xs font-semibold text-gray-700" title="Configure o OAuth do Mercado Pago para habilitar esta ação.">
                                                        Conectar filial
                                                    </button>
                                                @else
                                                    <a href="{{ route('admin.mercado-pago.authorize', $unit) }}" class="rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-700">
                                                        Conectar filial
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">Nenhuma filial cadastrada.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
