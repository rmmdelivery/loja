<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Integração Mercado Pago</h2>
                <p class="text-sm text-gray-500">Defina como a organização recebe e conecte as contas conforme a política escolhida.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-2">
        <div class="mx-auto max-w-7xl px-3 space-y-3">
            @if (request('oauth_status') === 'success' && request('oauth_message'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                    {{ request('oauth_message') }}
                </div>
            @endif

            @if (request('oauth_status') === 'error' && request('oauth_message'))
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    {{ request('oauth_message') }}
                </div>
            @endif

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

            @php
                $trialExpired = $hqUnit?->isTrialExpired() ?? false;
                $trialRemainingDays = $hqUnit?->trialRemainingDays() ?? 0;
                $trialRemainingHours = $hqUnit?->trialRemainingHours() ?? 0;
            @endphp

            <div class="rounded-xl border {{ $trialExpired ? 'border-red-200 bg-red-50' : 'border-amber-200 bg-amber-50' }} p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide {{ $trialExpired ? 'text-red-700' : 'text-amber-700' }}">Período de teste</p>
                        <h3 class="mt-1 text-sm font-semibold {{ $trialExpired ? 'text-red-900' : 'text-amber-900' }}">Teste grátis de 30 dias corridos</h3>
                        <p class="mt-1 text-sm {{ $trialExpired ? 'text-red-800' : 'text-amber-800' }}">Cadastro da organização: {{ $organization->created_at?->format('d/m/Y H:i') ?? 'não informado' }}.</p>
                        <p class="mt-1 text-sm {{ $trialExpired ? 'text-red-800' : 'text-amber-800' }}">Expiração prevista: {{ $hqUnit?->trial_ends_at?->format('d/m/Y H:i') ?? 'não disponível' }}.</p>
                    </div>

                    <div class="rounded-lg px-4 py-3 text-right {{ $trialExpired ? 'bg-red-100' : 'bg-white/70' }}">
                        @if ($trialExpired)
                            <div class="text-xs uppercase tracking-wide text-red-700">Status</div>
                            <div class="mt-1 text-sm font-semibold text-red-900">Teste expirado</div>
                        @else
                            <div class="text-xs uppercase tracking-wide text-amber-700">Contador</div>
                            <div class="mt-1 text-sm font-semibold text-amber-900">{{ $trialRemainingDays }}d {{ $trialRemainingHours }}h restantes</div>
                        @endif
                    </div>
                </div>
            </div>

            @if (auth()->user()?->hasRole('desenvolvedor'))
                <div class="rounded border bg-slate-50 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ferramenta de diagnóstico</p>
                            <h3 class="mt-1 text-sm font-semibold text-slate-900">Reconciliação manual de pagamentos</h3>
                            <p class="mt-2 max-w-3xl text-sm text-slate-600">Executa a reconciliação real do Mercado Pago para esta organização e abre abaixo um card com o status da execução, saída do comando e últimas linhas do log.</p>
                        </div>

                        <form method="POST" action="{{ route('admin.mercado-pago.reconcile') }}">
                            @csrf
                            <button class="inline-flex h-8 items-center justify-center rounded bg-green-600 px-2.5 text-xs font-semibold text-white hover:bg-green-700">Reconciliar pagamentos</button>
                        </form>
                    </div>

                    @if (session('mercado_pago_reconcile_report'))
                        <div class="mt-5">
                            <x-mercado-pago-reconcile-report-card :report="session('mercado_pago_reconcile_report')" />
                        </div>
                    @endif
                </div>
            @endif

            @unless ($oauthReady)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900">
                    <div class="font-semibold">OAuth do Mercado Pago ainda não está pronto nesta instalação.</div>
                    <div class="mt-1">Enquanto isso, os botões de conexão ficam travados porque não há como abrir a autorização com segurança.</div>
                    @if (! empty($oauthDiagnostics['missing']))
                        <div class="mt-3 text-sm">
                            Falta ajustar:
                            <span class="font-semibold">{{ implode(', ', $oauthDiagnostics['missing']) }}</span>
                        </div>
                    @endif
                    @if (! empty($oauthDiagnostics['redirect_uri']))
                        <div class="mt-2 text-sm">
                            Redirect URI configurada: <span class="font-semibold">{{ $oauthDiagnostics['redirect_uri'] }}</span>
                            @if (! $oauthDiagnostics['redirect_uri_valid'])
                                <span class="font-semibold text-red-700">(inválida: precisa ser HTTPS e central)</span>
                            @endif
                        </div>
                    @endif
                    <div class="mt-2 text-sm">Se as variáveis já existem em produção, isso normalmente indica cache antigo de configuração e pede reinício ou limpeza do config cache.</div>
                </div>
            @endunless

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="rounded border bg-white p-3 lg:col-span-2">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Política de recebimento</p>
                            <p class="mt-2 text-base font-semibold text-gray-900">{{ $organization->getMercadoPagoReceivingModeLabelAttribute() }}</p>
                            <p class="mt-2 text-sm text-gray-500">Essa escolha define se o dinheiro vai para a conta da organização ou para a conta de cada filial.</p>
                        </div>

                        <div class="rounded-lg bg-gray-50 px-4 py-3 text-right">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Comissão SaaS aplicada</div>
                            <div class="mt-1 text-sm font-semibold text-gray-900">{{ number_format((float) $effectiveCommission, 2, ',', '.') }}%</div>
                            <div class="mt-1 text-xs text-gray-500">
                                @if ($hqUnit?->isTrialActive())
                                    Trial ativo: 0% e até {{ $allowedActiveCombos }} combos
                                @else
                                    Plano atual: até {{ $allowedActiveCombos }} combos ativos
                                @endif
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.mercado-pago.organization.receiving-mode') }}" class="mt-5 space-y-4">
                        @csrf

                        <div class="grid gap-3 lg:grid-cols-2">
                            @foreach ($receivingModeOptions as $value => $label)
                                <label class="flex items-start gap-3 rounded-xl border border-gray-200 p-4 {{ old('mercado_pago_receiving_mode', $organization->mercadoPagoAccount?->receiving_mode) === $value ? 'border-sky-300 bg-sky-50' : 'bg-white' }} {{ $modeLocked ? 'opacity-70' : '' }}">
                                    <input type="radio" name="mercado_pago_receiving_mode" value="{{ $value }}" class="mt-1 border-gray-300 text-sky-600 focus:ring-sky-500" @checked(old('mercado_pago_receiving_mode', $organization->mercadoPagoAccount?->receiving_mode) === $value) @disabled($modeLocked)>
                                    <span>
                                        <span class="block text-sm font-semibold text-gray-900">{{ $label }}</span>
                                        <span class="mt-1 block text-sm text-gray-500">
                                            @if ($value === \App\Models\Organization::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION)
                                                As vendas continuam registradas na filial, mas o dinheiro entra na conta conectada da organização.
                                            @else
                                                Cada unidade recebe diretamente na própria conta Mercado Pago.
                                            @endif
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button class="inline-flex h-8 items-center justify-center rounded bg-green-600 px-2.5 text-xs font-semibold text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:bg-gray-300" @disabled($modeLocked)>Salvar política</button>
                            @if ($modeLocked)
                                <p class="text-sm text-amber-700">A organização já opera com conta por filial e possui filiais cadastradas. O retorno para centralização depende de ajuste operacional interno.</p>
                            @else
                                <p class="text-sm text-gray-500">Ao mudar para conta por filial, todas as novas cobranças passam a exigir conta própria em cada unidade.</p>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="rounded border bg-white p-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Resumo operacional</p>
                    <div class="mt-4 space-y-3 text-sm text-gray-600">
                        <div>
                            <div class="font-medium text-gray-900">Organização</div>
                            <div>{{ $organization->name }}</div>
                        </div>
                        <div>
                            <div class="font-medium text-gray-900">Slug (HQ)</div>
                            <div>{{ $hqUnit?->slug ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="font-medium text-gray-900">Filiais cadastradas</div>
                            <div>{{ $units->count() }}</div>
                        </div>
                        <div>
                            <div class="font-medium text-gray-900">Conta da organização</div>
                            <div>{{ $organization->isMercadoPagoConnected() ? 'Conectada' : 'Não conectada' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-1 rounded border bg-white p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Conta da organização</p>
                            <h3 class="mt-1 text-sm font-semibold text-gray-900">{{ $organization->name }}</h3>
                            <p class="text-sm text-gray-500">{{ $organization->usesOrganizationMercadoPagoAccount() ? 'Usada para receber todas as vendas das filiais.' : 'Não recebe diretamente neste modo.' }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $organization->isMercadoPagoConnected() ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ $organization->isMercadoPagoConnected() ? 'Conectada' : 'Não conectada' }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">
                        @if ($organization->usesOrganizationMercadoPagoAccount())
                            <p>Com a opção de reter faturamento, a conta da organização é a origem de todos os pagamentos PIX do tenant.</p>
                        @else
                            <p>Com conta própria por filial, a conta da organização não é usada nas cobranças do checkout.</p>
                        @endif

                        <p class="text-amber-700">Para gerar QR Code PIX, a conta conectada precisa ter uma chave PIX ativa e habilitação de cobrança no próprio Mercado Pago.</p>

                        @if ($organization->mercadoPagoAccount?->connected_at)
                            <p>Conectada em {{ $organization->mercadoPagoAccount->connected_at->format('d/m/Y H:i') }}.</p>
                        @endif
                    </div>

                    <div class="mt-5 flex flex-wrap gap-3">
                        @if ($organization->isMercadoPagoConnected())
                            <form method="POST" action="{{ route('admin.mercado-pago.organization.disconnect') }}">
                                @csrf
                                <button class="inline-flex h-8 items-center justify-center rounded bg-red-600 px-2.5 text-xs font-semibold text-white hover:bg-red-700">Desconectar organização</button>
                            </form>
                        @elseif ($organization->usesUnitMercadoPagoAccounts())
                            <button type="button" class="cursor-not-allowed inline-flex h-8 items-center justify-center rounded bg-gray-300 px-2.5 text-xs font-semibold text-gray-700" title="Neste modo, a cobrança é feita nas contas das filiais.">Conta não usada neste modo</button>
                        @elseif (! $oauthReady)
                            <button type="button" class="cursor-not-allowed inline-flex h-8 items-center justify-center rounded bg-gray-300 px-2.5 text-xs font-semibold text-gray-700" title="Configure o OAuth do Mercado Pago para habilitar esta ação.">Conectar organização</button>
                        @else
                            <a href="{{ route('admin.mercado-pago.organization.authorize') }}" class="inline-flex h-8 items-center justify-center rounded bg-green-600 px-2.5 text-xs font-semibold text-white hover:bg-green-700">Conectar organização</a>
                        @endif
                    </div>
                </div>

                @if ($organization->usesUnitMercadoPagoAccounts())
                    <div class="lg:col-span-2 rounded border bg-white p-3">
                        <h3 class="text-sm font-semibold text-gray-900">Cadastro de contas por filial</h3>
                        <p class="mt-1 text-sm text-gray-500">Cada filial precisa manter a própria conta conectada para receber seus pagamentos.</p>

                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Filial</th>
                                        <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Status</th>
                                        <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Conta usada no checkout</th>
                                        <th class="px-2 py-1 text-left text-[11px] font-medium text-gray-500">Ações</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @forelse ($units as $unit)
                                        @php
                                            $usesOwnAccount = $unit->isMercadoPagoConnected();
                                            $readyToCharge = $usesOwnAccount;
                                        @endphp
                                        <tr>
                                            <td class="px-2 py-1">
                                                <div class="font-medium text-gray-900">{{ $unit->name }}</div>
                                                <div class="text-xs text-gray-500">{{ $unit->slug }}{{ $unit->is_headquarters ? ' • Matriz' : '' }}</div>
                                            </td>
                                            <td class="px-2 py-1">
                                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $readyToCharge ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ $readyToCharge ? 'Pronta para cobrar' : 'Pendente' }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                {{ $usesOwnAccount ? 'Conta própria da filial' : 'Filial sem conta conectada' }}
                                                <div class="mt-1 text-xs text-gray-500">Comissão SaaS: {{ number_format((float) ($effectiveCommission ?? $defaultCommission), 2, ',', '.') }}%</div>
                                                <div class="mt-1 text-xs text-amber-700">A filial precisa ter chave PIX ativa no Mercado Pago para emitir QR Code.</div>
                                            </td>
                                            <td class="px-2 py-1">
                                                <div class="flex flex-wrap gap-2">
                                                    @if ($usesOwnAccount)
                                                        <form method="POST" action="{{ route('admin.mercado-pago.disconnect', $unit) }}">
                                                            @csrf
                                                            <button class="inline-flex h-8 items-center justify-center rounded bg-red-600 px-2.5 text-xs font-semibold text-white hover:bg-red-700">Desconectar filial</button>
                                                        </form>
                                                    @elseif (! $oauthReady)
                                                        <button type="button" class="cursor-not-allowed inline-flex h-8 items-center justify-center rounded bg-gray-300 px-2.5 text-xs font-semibold text-gray-700" title="Configure o OAuth do Mercado Pago para habilitar esta ação.">Conectar filial</button>
                                                    @else
                                                        <a href="{{ route('admin.mercado-pago.authorize', $unit) }}" class="inline-flex h-8 items-center justify-center rounded bg-green-600 px-2.5 text-xs font-semibold text-white hover:bg-green-700">Conectar filial</a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-2 py-4 text-center text-gray-500">Nenhuma filial cadastrada.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="lg:col-span-2 rounded border bg-white p-3">
                        <h3 class="text-sm font-semibold text-gray-900">Cadastro de contas por filial</h3>
                        <p class="mt-1 text-sm text-gray-500">Esta tela só aparece quando a organização escolhe a opção “cada filial tem que ter sua própria conta”.</p>

                        <div class="mt-4 rounded-lg border border-gray-200 bg-gray-50 px-4 py-4 text-sm text-gray-700">
                            No modo atual, o faturamento fica retido na organização. Por isso, as filiais não exibem cadastro de conta própria.
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
