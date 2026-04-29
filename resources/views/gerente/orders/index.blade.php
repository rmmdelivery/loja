{{-- resources/views/gerente/orders/index.blade.php --}}
<x-app-layout>

    <div class="py-4">
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6">
            @if (session('status'))
                <div
                    x-data="{ visible: true }"
                    x-init="setTimeout(() => visible = false, 5000)"
                    x-show="visible"
                    x-transition.opacity.duration.300ms
                    class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200"
                >
                    {{ session('status') }}
                </div>
            @endif

            @php
                $report = $reconciliationReport ?? null;
                $palette = match ($report['status'] ?? null) {
                    'error' => [
                        'wrapper' => 'border-red-200 bg-red-50',
                        'badge' => 'bg-red-100 text-red-700',
                        'text' => 'text-red-900',
                        'muted' => 'text-red-700',
                    ],
                    'success' => [
                        'wrapper' => 'border-emerald-200 bg-emerald-50',
                        'badge' => 'bg-emerald-100 text-emerald-700',
                        'text' => 'text-emerald-900',
                        'muted' => 'text-emerald-700',
                    ],
                    default => [
                        'wrapper' => 'border-amber-200 bg-amber-50',
                        'badge' => 'bg-amber-100 text-amber-700',
                        'text' => 'text-amber-900',
                        'muted' => 'text-amber-700',
                    ],
                };
                $lastReconciledAt = !empty($report['reconciled_at']) ? \Illuminate\Support\Carbon::parse($report['reconciled_at']) : null;
                $displayStatusLabel = (string) ($report['status_label'] ?? 'Aguardando execução');

                if ($displayStatusLabel === 'Sem pendências') {
                    $displayStatusLabel = 'Aguardando execução';
                }

                $isZeroReconciliationReport = is_array($report)
                    && (int) ($report['total'] ?? 0) === 0
                    && (int) ($report['reconciled'] ?? 0) === 0
                    && (int) ($report['unchanged'] ?? 0) === 0
                    && (int) ($report['failed'] ?? 0) === 0;
            @endphp

            <div class="mb-4 rounded-lg border px-4 py-4 {{ $palette['wrapper'] }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide {{ $palette['muted'] }}">Status da reconciliação</p>
                        <h3 class="mt-1 text-base font-semibold {{ $palette['text'] }}">Reconciliação de pagamentos</h3>
                        <p class="mt-2 text-sm {{ $palette['muted'] }}">
                            @if ($lastReconciledAt)
                                Última execução em {{ $lastReconciledAt->format('d/m/Y H:i:s') }}.
                            @else
                                Assim que alguém usar o botão de reconciliar, o retorno aparece aqui com data, hora e resumo da execução.
                            @endif
                        </p>
                    </div>

                    <div class="flex w-full flex-col items-start gap-2 sm:w-auto sm:items-end">
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $palette['badge'] }}">
                            {{ $displayStatusLabel }}
                        </span>

                        <form method="POST" action="{{ route('gerente.pedidos.reconcile') }}" onsubmit="const button=this.querySelector('[data-reconcile-button]'); const idle=this.querySelector('[data-reconcile-idle]'); const busy=this.querySelector('[data-reconcile-busy]'); if(button){button.disabled=true; button.classList.add('opacity-70','cursor-wait');} if(idle){idle.classList.add('hidden');} if(busy){busy.classList.remove('hidden');}">
                            @csrf
                            <x-secondary-button type="submit" class="w-full justify-center text-xs sm:w-auto sm:text-sm" data-reconcile-button>
                                <span data-reconcile-idle>Reconciliar pagamentos</span>
                                <span data-reconcile-busy class="hidden">Reconciliando...</span>
                            </x-secondary-button>
                        </form>
                    </div>
                </div>

                @if ($report && ! $isZeroReconciliationReport)
                    <div class="mt-4 grid gap-3 sm:grid-cols-4">
                        <div class="rounded-md bg-white/80 px-3 py-2">
                            <div class="text-[11px] uppercase tracking-wide text-gray-500">Verificados</div>
                            <div class="mt-1 text-lg font-semibold text-gray-900">{{ $report['total'] }}</div>
                        </div>
                        <div class="rounded-md bg-white/80 px-3 py-2">
                            <div class="text-[11px] uppercase tracking-wide text-gray-500">Atualizados</div>
                            <div class="mt-1 text-lg font-semibold text-gray-900">{{ $report['reconciled'] }}</div>
                        </div>
                        <div class="rounded-md bg-white/80 px-3 py-2">
                            <div class="text-[11px] uppercase tracking-wide text-gray-500">Sem alteração</div>
                            <div class="mt-1 text-lg font-semibold text-gray-900">{{ $report['unchanged'] }}</div>
                        </div>
                        <div class="rounded-md bg-white/80 px-3 py-2">
                            <div class="text-[11px] uppercase tracking-wide text-gray-500">Falhas</div>
                            <div class="mt-1 text-lg font-semibold text-gray-900">{{ $report['failed'] }}</div>
                        </div>
                    </div>

                    <p class="mt-4 text-sm text-gray-700">{{ $report['message'] }}</p>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-4 sm:p-6">
                    {{-- Filtros --}}
                    <form method="GET" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                        <input
                            type="text"
                            name="q"
                            value="{{ $q }}"
                            placeholder="Buscar: #id, nome, e-mail, rastreio"
                            class="w-full rounded-md border-gray-300 text-sm sm:col-span-2 lg:col-span-2"
                        >

                        <select name="status" class="w-full rounded-md border-gray-300 text-sm">
                            <option value="">Pagamento (todos)</option>
                            @foreach ($paymentStatuses as $k => $v)
                                <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>

                        <select name="fulfillment" class="w-full rounded-md border-gray-300 text-sm">
                            <option value="">Rastreio (todos)</option>
                            @foreach ($fulfillmentStatuses as $k => $v)
                                <option value="{{ $k }}" @selected($fulfillment === $k)>{{ $v }}</option>
                            @endforeach
                        </select>

                        <div class="form-actions sm:col-span-2 lg:col-span-2 lg:justify-end">
                            <x-primary-button class="w-full justify-center text-sm sm:w-auto">Filtrar</x-primary-button>
                            <a href="{{ route('gerente.pedidos.print-settings') }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 sm:w-auto">
                                Configurar impressão
                            </a>
                        </div>

                        {{-- Atalhos rápidos no mobile (opcional) --}}
                        <div class="sm:hidden col-span-1">
                            <div class="mt-1 flex flex-wrap gap-2">
                                <a href="{{ route('gerente.pedidos.index') }}" class="text-xs rounded-full border px-3 py-1">Todos</a>
                                <a href="{{ route('gerente.pedidos.index', ['status' => 'pending']) }}" class="text-xs rounded-full border px-3 py-1">Pendentes</a>
                                <a href="{{ route('gerente.pedidos.index', ['status' => 'paid']) }}" class="text-xs rounded-full border px-3 py-1">Pagos</a>
                                <a href="{{ route('gerente.pedidos.index', ['status' => 'cancelled']) }}" class="text-xs rounded-full border px-3 py-1">Cancelados</a>
                            </div>
                        </div>
                    </form>

                    {{-- LISTA MOBILE (CARDS) — visível < sm --}}
                    <div class="space-y-3 sm:hidden">
                        @forelse ($orders as $o)
                            <div class="rounded-lg border border-gray-200 p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="font-semibold text-gray-900">#{{ $o->id }}</div>
                                        <div class="text-xs text-gray-500">{{ $o->created_at?->format('d/m/Y H:i') }}</div>
                                    </div>
                                    <div class="flex flex-col items-end gap-1">
                                        <span @class([
                                            'inline-flex items-center px-2 py-1 rounded-full text-xs',
                                            'bg-yellow-100 text-yellow-800' => $o->status === 'pending',
                                            'bg-green-100 text-green-800' => $o->status === 'paid',
                                            'bg-red-100 text-red-800' => $o->status === 'cancelled',
                                            'bg-gray-100 text-gray-800' => !in_array($o->status, ['pending', 'paid', 'cancelled']),
                                        ])>
                                            {{ $o->payment_status_label }}
                                        </span>
                                        @if ($o->payment_confirmed_at)
                                            <span class="text-[10px] text-gray-500">{{ $o->payment_confirmed_at->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-2 text-sm">
                                    <div class="font-medium truncate">
                                        {{ $o->customer_name ?? $o->user?->name }}
                                    </div>
                                    @if($o->customer_phone)
                                        <a href="https://web.whatsapp.com/send?phone={{ preg_replace('/[^0-9+]/', '', $o->customer_phone) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 mt-1 text-xs text-green-600 hover:text-green-700 hover:underline">
                                            <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.67-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.076 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421-7.403h-.004a9.87 9.87 0 00-5.031 1.378l-.361.214-3.741-.982.998 3.645-.235.364a9.964 9.964 0 001.512 5.224c.767 1.327 1.783 2.487 3.03 3.352l.355.236 3.87.925-.96-3.71.231-.362a9.968 9.968 0 002.869-5.335c.17-.763.133-1.59-.098-2.4-.27-1.37-.8-2.636-1.577-3.752-.777-1.115-1.735-2.038-2.866-2.726-1.13-.688-2.432-1.084-3.77-1.084-1.338 0-2.642.396-3.77 1.084-1.131.688-2.089 1.61-2.866 2.726-.777 1.115-1.307 2.38-1.577 3.752-.27 1.37-.226 2.796.156 4.238.27 1.37.8 2.636 1.577 3.752.777 1.116 1.735 2.038 2.866 2.726 1.13.688 2.432 1.084 3.77 1.084z"/></svg>
                                            <span>{{ $o->customer_phone }}</span>
                                        </a>
                                    @endif
                                </div>

                                <div class="mt-2 grid grid-cols-2 gap-2 text-sm">
                                    <div class="text-gray-600">Total</div>
                                    <div class="text-right font-semibold">
                                        R$ {{ number_format($o->total, 2, ',', '.') }}
                                    </div>

                                    <div class="text-gray-600">Pagamento</div>
                                    <div class="text-right flex flex-col items-end gap-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] {{ $o->payment_status_badge }}">
                                            {{ $o->payment_status_label }}
                                        </span>
                                        @if ($o->payment_confirmed_at)
                                            <span class="text-[10px] text-gray-500">{{ $o->payment_confirmed_at->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </div>

                                    <div class="text-gray-600">Rastreio</div>
                                    <div class="text-right">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] {{ $o->fulfillment_badge_class }}">
                                            {{ $o->fulfillment_status_label }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Atualização rápida --}}
                                <form method="POST" action="{{ route('gerente.pedidos.update', $o) }}" class="mt-3 form-mobile">
                                    @csrf @method('PATCH')

                                    <select name="fulfillment_status" class="w-full rounded-md border-gray-300 text-sm">
                                        <option value="aguardando" @selected($o->fulfillment_status === 'aguardando')>Aguardando</option>
                                        <option value="em_transito" @selected($o->fulfillment_status === 'em_transito')>Em trânsito</option>
                                        <option value="preparado" @selected($o->fulfillment_status === 'preparado')>Preparado</option>
                                        <option value="entregue" @selected($o->fulfillment_status === 'entregue')>Entregue</option>
                                        <option value="cancelado" @selected($o->fulfillment_status === 'cancelado')>Cancelado</option>
                                    </select>

                                    <div class="form-actions">
                                        <x-primary-button class="w-full justify-center text-sm">Salvar</x-primary-button>
                                    </div>
                                </form>

                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <a href="{{ route('gerente.pedidos.receipt', ['order' => $o->id]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex w-full items-center justify-center rounded-md border border-gray-300 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                        Ver extrato
                                    </a>
                                    <a href="{{ route('gerente.pedidos.receipt', ['order' => $o->id, 'print' => 1]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex w-full items-center justify-center rounded-md border border-indigo-300 px-3 py-2 text-xs font-medium text-indigo-700 hover:bg-indigo-50">
                                        Imprimir
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-gray-500 py-8">Nenhum pedido encontrado.</div>
                        @endforelse

                        <div class="pt-2">
                            {{ $orders->withQueryString()->links() }}
                        </div>
                    </div>

                    {{-- TABELA DESKTOP — visível ≥ sm --}}
                    <div class="hidden sm:block">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="text-left text-gray-500 border-b">
                                    <tr>
                                        <th class="py-2 pr-4">#</th>
                                        <th class="py-2 pr-4">Data</th>
                                        <th class="py-2 pr-4">Cliente</th>
                                        <th class="py-2 pr-4">Total</th>
                                        <th class="py-2 pr-4">Pagamento</th>
                                        <th class="py-2 pr-4">Rastreio</th>
                                        <th class="py-2 pr-4 w-52 sm:w-64">Atualizar</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    @forelse ($orders as $o)
                                        <tr class="align-top">
                                            <td class="py-3 pr-4 font-medium">#{{ $o->id }}</td>
                                            <td class="py-3 pr-4 whitespace-nowrap">{{ $o->created_at?->format('d/m/Y H:i') }}</td>
                                            <td class="py-3 pr-4">
                                                <div class="font-medium truncate max-w-[220px]">{{ $o->customer_name ?? $o->user?->name }}</div>
                                                @if($o->customer_phone)
                                                    <a href="https://web.whatsapp.com/send?phone={{ preg_replace('/[^0-9+]/', '', $o->customer_phone) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 mt-1 text-xs text-green-600 hover:text-green-700 hover:underline">
                                                        <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.67-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.076 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421-7.403h-.004a9.87 9.87 0 00-5.031 1.378l-.361.214-3.741-.982.998 3.645-.235.364a9.964 9.964 0 001.512 5.224c.767 1.327 1.783 2.487 3.03 3.352l.355.236 3.87.925-.96-3.71.231-.362a9.968 9.968 0 002.869-5.335c.17-.763.133-1.59-.098-2.4-.27-1.37-.8-2.636-1.577-3.752-.777-1.115-1.735-2.038-2.866-2.726-1.13-.688-2.432-1.084-3.77-1.084-1.338 0-2.642.396-3.77 1.084-1.131.688-2.089 1.61-2.866 2.726-.777 1.115-1.307 2.38-1.577 3.752-.27 1.37-.226 2.796.156 4.238.27 1.37.8 2.636 1.577 3.752.777 1.116 1.735 2.038 2.866 2.726 1.13.688 2.432 1.084 3.77 1.084z"/></svg>
                                                        <span>{{ $o->customer_phone }}</span>
                                                    </a>
                                                @endif
                                            </td>
                                            <td class="py-3 pr-4 font-semibold whitespace-nowrap">
                                                R$ {{ number_format($o->total,2,',','.') }}
                                            </td>
                                            <td class="py-3 pr-4">
                                                <div class="flex flex-col gap-1">
                                                    <span @class([
                                                        'inline-flex items-center px-2 py-1 rounded-full text-xs w-fit',
                                                        'bg-yellow-100 text-yellow-800' => $o->status === 'pending',
                                                        'bg-green-100 text-green-800' => $o->status === 'paid',
                                                        'bg-red-100 text-red-800' => $o->status === 'cancelled',
                                                        'bg-gray-100 text-gray-800' => !in_array($o->status, ['pending', 'paid', 'cancelled']),
                                                    ])>
                                                        {{ $o->payment_status_label }}
                                                    </span>
                                                    @if ($o->payment_confirmed_at)
                                                        <span class="text-xs text-gray-500">Confirmado em {{ $o->payment_confirmed_at->format('d/m/Y H:i') }}</span>
                                                    @elseif ($o->payment && $o->payment->status)
                                                        <span class="text-xs text-gray-500">Status MP: {{ ucfirst(str_replace('_', ' ', $o->payment->status)) }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-3 pr-4">
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs {{ $o->fulfillment_badge_class }}">
                                                    {{ $o->fulfillment_status_label }}
                                                </span>
                                            </td>
                                            <td class="py-3 pr-4">
                                                <form method="POST" action="{{ route('gerente.pedidos.update', $o) }}"
                                                      class="flex flex-col gap-2 xl:flex-row xl:items-center">
                                                    @csrf @method('PATCH')

                                                    <select name="fulfillment_status" class="rounded-md border-gray-300 text-xs xl:min-w-[148px]">
                                                        <option value="aguardando" @selected($o->fulfillment_status === 'aguardando')>Aguardando</option>
                                                        <option value="em_transito" @selected($o->fulfillment_status === 'em_transito')>Em trânsito</option>
                                                        <option value="entregue" @selected($o->fulfillment_status === 'entregue')>Entregue</option>
                                                        <option value="cancelado" @selected($o->fulfillment_status === 'cancelado')>Cancelado</option>
                                                    </select>

                                                    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                                                        <x-primary-button class="text-xs px-3 py-2 whitespace-nowrap">Salvar</x-primary-button>
                                                        <a href="{{ route('gerente.pedidos.receipt', ['order' => $o->id]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-md border border-gray-300 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 whitespace-nowrap">
                                                            Ver extrato
                                                        </a>
                                                        <a href="{{ route('gerente.pedidos.receipt', ['order' => $o->id, 'print' => 1]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-md border border-indigo-300 px-3 py-2 text-xs font-medium text-indigo-700 hover:bg-indigo-50 whitespace-nowrap">
                                                            Imprimir
                                                        </a>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="py-6 text-center text-gray-500">Nenhum pedido encontrado.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            {{ $orders->withQueryString()->links() }}
                        </div>
                    </div>
                </div> {{-- /p --}}
            </div> {{-- /card --}}
        </div>
    </div>
</x-app-layout>
