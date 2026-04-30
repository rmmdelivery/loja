<x-app-layout>
    <div class="py-3 sm:py-4 bg-gray-200 min-h-screen" x-data="kdsState({ orders: {{ Js::from($kdsOrders) }}, statusFilter: {{ Js::from($statusFilter ?? 'approved') }}, pollUrl: '{{ route("dashboard.kds") }}', updateOrderUrlTemplate: '{{ route("gerente.pedidos.update", ["order" => "__ORDER__"]) }}', gerenteOrdersIndexUrl: '{{ route("gerente.pedidos.index") }}', csrfToken: '{{ csrf_token() }}' })" x-cloak>

        <script>
                window.kdsState = ({ orders, statusFilter, pollUrl, updateOrderUrlTemplate, gerenteOrdersIndexUrl, csrfToken }) => ({
                    orders,
                    statusFilter,
                    pollUrl,
                    updateOrderUrlTemplate,
                    gerenteOrdersIndexUrl,
                    csrfToken,
                    clock: '',
                    _tick: 0,

                    orderUpdateUrl(orderId) {
                    return this.updateOrderUrlTemplate.replace('__ORDER__', String(orderId));
                    },

                    init() {
                        const tick = () => {
                            const now = new Date();
                            this.clock = now.toTimeString().slice(0, 5);
                            this._tick++;
                        };

                        tick();
                        setInterval(tick, 1000);
                        setInterval(() => this.poll(false), 30000);
                    },

                    elapsedSec(order) {
                        void this._tick;
                        const ref = order.arrived_at ? new Date(order.arrived_at) : new Date(order.created_at);

                        if (order.producao === 'preparado' && order.producao_preparado_at) {
                            const finished = new Date(order.producao_preparado_at);
                            return Math.max(0, Math.floor((finished.getTime() - ref.getTime()) / 1000));
                        }

                        return Math.max(0, Math.floor((Date.now() - ref.getTime()) / 1000));
                    },

                    elapsed(order) {
                        const s = this.elapsedSec(order);
                        const m = String(Math.floor(s / 60)).padStart(2, '0');
                        const r = String(s % 60).padStart(2, '0');
                        return `${m}:${r}`;
                    },

                    urgency(order) {
                        const min = this.elapsedSec(order) / 60;
                        if (min >= 10) return 'critical';
                        if (min >= 5) return 'warning';
                        return 'normal';
                    },

                    cardClasses(order) {
                        if (order.is_recovered) return 'border-blue-500';

                        const u = this.urgency(order);
                        if (u === 'critical') return 'border-red-500';
                        if (u === 'warning') return 'border-orange-500';
                        return 'border-transparent';
                    },

                    timerClasses(order) {
                        const u = this.urgency(order);
                        if (u === 'critical') return 'text-red-600';
                        if (u === 'warning') return 'text-orange-600';
                        return 'text-green-600';
                    },

                    fmtTime(iso) {
                        if (!iso) return '-';
                        return new Date(iso).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
                    },

                    fmtDateTime(iso) {
                        if (!iso) return '-';
                        return new Date(iso).toLocaleString('pt-BR', {
                            day: '2-digit',
                            month: '2-digit',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit',
                        });
                    },

                    applyFilter() {
                        const pageUrl = new URL(window.location.href);
                        pageUrl.searchParams.set('status', this.statusFilter);
                        window.location.assign(pageUrl.toString());
                    },

                    async poll(updateUrl) {
                        try {
                            const url = new URL(this.pollUrl, window.location.origin);
                            url.searchParams.set('status', this.statusFilter);

                            const res = await fetch(url.toString(), {
                                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                            });

                            if (res.ok) {
                                this.orders = await res.json();

                                if (updateUrl) {
                                    const pageUrl = new URL(window.location.href);
                                    pageUrl.searchParams.set('status', this.statusFilter);
                                    window.history.replaceState({}, '', pageUrl.toString());
                                }
                            }
                        } catch (_) {}
                    },
                });
        </script>

        <!-- HEADER (separado como no seu desenho) -->
        <div class="mx-auto max-w-7xl px-3 mb-3">
            <div class="bg-white border-2 border-gray-300 rounded-lg px-4 py-3 flex justify-between items-center shadow-sm">
                <div>
                    <div class="font-bold text-gray-800">👉 Painel de Produção</div>
                    <div class="text-xs text-gray-500">Pedidos em tempo real</div>
                </div>

                <div class="text-xl sm:text-2xl font-mono font-bold text-gray-700" x-text="clock"></div>

                <select x-model="statusFilter"
                    @change="applyFilter()"
                        class="border border-gray-300 rounded px-2 py-1 text-sm">
                    <option value="approved">Pago</option>
                    <option value="pending">Aguardando</option>
                    <option value="prepared">Preparado</option>
                </select>
            </div>
        </div>

        <!-- ÁREA PRINCIPAL (igual seu quadro bege) -->
        <div class="mx-auto max-w-7xl px-3">
            <div class="bg-yellow-100 border-4 border-gray-400 rounded-lg p-4 min-h-[500px]">

                <template x-if="orders.length === 0">
                    <div class="flex items-center justify-center h-40 text-gray-500 text-sm font-medium">
                        Nenhum pedido encontrado
                    </div>
                </template>

                <div class="grid gap-4"
                     style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">

                    <template x-for="order in orders" :key="order.id">
                        <article class="bg-white border-2 rounded-md shadow-sm flex flex-col"
                                 :class="cardClasses(order)">

                            <!-- topo -->
                            <div class="px-3 py-2 flex justify-between items-start border-b">
                                <div>
                                    <div class="font-black text-lg text-gray-800"
                                         x-text="'#' + order.id"></div>

                                    <div class="text-xs text-gray-500"
                                         x-text="order.customer_name"></div>
                                </div>

                                <div class="text-xs text-gray-400"
                                     x-text="fmtTime(order.arrived_at)"></div>
                            </div>

                            <!-- itens -->
                            <ul class="px-3 py-2 text-sm flex-1 space-y-1">
                                <template x-for="(item, idx) in order.items" :key="idx">
                                    <li class="flex gap-2 items-start">
                                        <span class="w-6 text-right text-gray-400 shrink-0"
                                              x-text="item.qty + 'x'"></span>
                                        <span class="flex-1">
                                            <span class="text-gray-800 font-medium" x-text="item.name"></span>
                                            <span x-show="item.type === 'promotion_combo'"
                                                  class="ml-1 inline-block rounded bg-orange-100 px-1 text-[10px] font-bold text-orange-700 uppercase tracking-wide">
                                                Combo
                                            </span>
                                              <span x-show="item.type === 'beverage'"
                                                  class="ml-1 inline-block rounded bg-sky-100 px-1 text-[10px] font-bold text-sky-700 uppercase tracking-wide">
                                                Bebida
                                              </span>
                                            <span x-show="item.size_label"
                                                  class="block text-xs text-gray-400 mt-0.5"
                                                  x-text="item.size_label"></span>
                                        </span>
                                    </li>
                                </template>
                            </ul>

                            <!-- tempo -->
                            <div class="px-3 py-2 border-t flex justify-between items-center">
                                <span class="text-xs text-gray-400" x-text="order.producao === 'preparado' ? 'Tempo finalizado' : 'Tempo'"></span>
                                <span class="font-mono font-bold text-lg"
                                      :class="timerClasses(order)"
                                      x-text="elapsed(order)"></span>
                            </div>

                            <div x-show="order.producao === 'preparado' && order.producao_preparado_at" class="px-3 py-2 border-t text-xs text-gray-600">
                                Finalizado em <span class="font-semibold" x-text="fmtDateTime(order.producao_preparado_at)"></span>
                            </div>

                            <form method="POST" class="px-3 py-2 border-t" :action="orderUpdateUrl(order.id)">
                                <input type="hidden" name="_token" :value="csrfToken">
                                <input type="hidden" name="_method" value="PATCH">
                                <input type="hidden" name="source" value="dashboard_kds">
                                <input type="hidden" name="producao" :value="order.producao === 'preparado' ? 'aguardando' : 'preparado'">
                                <input type="hidden" name="redirect_to" :value="gerenteOrdersIndexUrl">
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center rounded-md px-3 py-2 text-sm font-semibold text-white"
                                        :class="order.producao === 'preparado' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-green-600 hover:bg-green-700'"
                                        x-text="order.producao === 'preparado' ? 'Voltar para aguardando' : 'Finalizado'">
                                </button>
                            </form>

                        </article>
                    </template>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
