{{-- resources/views/dashboard.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900 leading-tight">
            Dashboard
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Cards resumidos --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                {{-- Receita do dia (pagos) --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-2xl p-5">
                    <div class="text-sm text-gray-500">Receita do Dia</div>
                    <div class="mt-2 text-3xl font-bold">
                        R$ {{ number_format(($receitaDia ?? 0), 2, ',', '.') }}
                    </div>
                    <div class="mt-1 text-xs text-gray-400">Somente pedidos pagos</div>
                </div>

                {{-- Receita do mês (pagos) --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-2xl p-5">
                    <div class="text-sm text-gray-500">Receita do Mês</div>
                    <div class="mt-2 text-3xl font-bold">
                        R$ {{ number_format(($receitaMes ?? 0), 2, ',', '.') }}
                    </div>
                    <div class="mt-1 text-xs text-gray-400">Somente pedidos pagos</div>
                </div>

                {{-- Produtos Ativos (active = 0) --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-2xl p-5">
                    <div class="text-sm text-gray-500">Produtos Ativos</div>
                    <div class="mt-2 text-3xl font-bold">
                        {{ $qtdProdutosAtivos ?? 0 }}
                    </div>
                    <div class="mt-1 text-xs text-gray-400">Regra: <code>active = 0</code></div>
                </div>

                {{-- Produtos Esgotados (geral, stock ≤ 10) --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-2xl p-5">
                    <div class="text-sm text-gray-500">Produtos Esgotados</div>
                    <div class="mt-2 text-3xl font-bold">
                        {{ $qtdProdutosEsgotados ?? 0 }}
                    </div>
                    <div class="mt-1 text-xs text-gray-400">Regra: <code>stock &le; 10</code> (independente de <code>active</code>)</div>
                </div>

                {{-- SAC em Aberto --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-2xl p-5">
                    <div class="text-sm text-gray-500">SAC em Aberto</div>
                    <div class="mt-2 text-3xl font-bold">
                        {{ $totalSacAberto ?? 0 }}
                    </div>
                    <div class="mt-1 text-xs text-gray-400">Regra: <code>status IN ('open','aberto')</code></div>
                </div>

                {{-- Pedidos em Separação (contador) --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-2xl p-5">
                    <div class="text-sm text-gray-500">Pedidos em Separação</div>
                    <div class="mt-2 text-3xl font-bold">
                        {{ $qtdPedidosSeparacao ?? (isset($pedidosSeparacao) ? $pedidosSeparacao->count() : 0) }}
                    </div>
                    <div class="mt-1 text-xs text-gray-400">
                        Regra: <code>fulfillment_status = 'separacao'</code>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm rounded-2xl p-5 sm:col-span-2 lg:col-span-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="text-sm text-gray-500">Entrega por raio</div>
                            <div class="mt-2 text-xl font-bold text-gray-900">Configurar endereço da loja e valor por distância</div>
                            <div class="mt-1 text-xs text-gray-400">Defina a origem da entrega e as faixas cobradas por km.</div>
                        </div>
                        <a href="{{ route('adm.entrega.index') }}" class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white hover:bg-orange-600">
                            Abrir configuração de entrega
                        </a>
                    </div>
                </div>
            </div>

            {{-- Lista: Pedidos em separação --}}
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl">
                <div class="p-5 border-b">
                    <h3 class="text-lg font-semibold">Pedidos em Separação</h3>
                    <p class="text-sm text-gray-500">Listando pedidos com <code>fulfillment_status = 'separacao'</code>.</p>
                </div>

                <div class="p-5 overflow-x-auto">
                    @if(empty($pedidosSeparacao) || $pedidosSeparacao->isEmpty())
                        <div class="text-sm text-gray-500">Nenhum pedido em separação no momento.</div>
                    @else
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-600 border-b">
                                    <th class="py-2 pr-4">#</th>
                                    <th class="py-2 pr-4">Cliente</th>
                                    <th class="py-2 pr-4">E-mail</th>
                                    <th class="py-2 pr-4">Total</th>
                                    <th class="py-2 pr-4">Criado em</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($pedidosSeparacao as $pedido)
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">#{{ $pedido['id'] ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ $pedido['customer_name'] ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ $pedido['customer_email'] ?? '—' }}</td>
                                        <td class="py-2 pr-4">R$ {{ number_format((float)($pedido['total'] ?? 0), 2, ',', '.') }}</td>
                                        <td class="py-2 pr-4">{{ !empty($pedido['created_at']) ? \Illuminate\Support\Carbon::parse($pedido['created_at'])->format('d/m/Y H:i') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

            {{-- Lista: Produtos esgotados na vitrine (active = 0 OU stock ≤ 10) --}}
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl">
                <div class="p-5 border-b">
                    <h3 class="text-lg font-semibold">Produtos Esgotados na Vitrine</h3>

                </div>

                <div class="p-5 overflow-x-auto">
                    @if(empty($produtosEsgotados) || $produtosEsgotados->isEmpty())
                        <div class="text-sm text-green-700">Nenhum produto para alertar na vitrine. 🎉</div>
                    @else
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-600 border-b">
                                    <th class="py-2 pr-4">#</th>
                                    <th class="py-2 pr-4">SKU</th>
                                    <th class="py-2 pr-4">Nome</th>
                                    <th class="py-2 pr-4">Estoque</th>
                                    <th class="py-2 pr-4">Ativo?</th>
                                    <th class="py-2 pr-4">Motivo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($produtosEsgotados as $p)
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">{{ $p['id'] ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ $p['sku'] ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ $p['name'] ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ $p['stock'] ?? '—' }}</td>
                                        <td class="py-2 pr-4">
                                            @if(!is_null($p['active'] ?? null))
                                                {{ (int)($p['active'] ?? 0) === 1 ? 'Sim' : 'Não' }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="py-2 pr-4">{{ $p['motivo'] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
