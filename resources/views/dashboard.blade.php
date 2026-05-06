<x-app-layout>
    <div class="py-2 bg-slate-50" x-data="kdsState({ orders: {{ Js::from($kdsOrders) }}, statusFilter: {{ Js::from($statusFilter ?? 'approved') }}, pollUrl: '{{ route("dashboard.kds") }}', updateOrderUrlTemplate: '{{ route("gerente.pedidos.update", ["order" => "__ORDER__"]) }}', gerenteOrdersIndexUrl: '{{ route("gerente.pedidos.index") }}', csrfToken: '{{ csrf_token() }}' })" x-cloak>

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

                    totalOrders() {
                        return this.orders.length;
                    },

                    inProduction() {
                        return this.orders.filter(order => order.producao !== 'preparado').length;
                    },

                    avgMinutes() {
                        if (!this.orders.length) return 0;
                        const totalSec = this.orders.reduce((acc, order) => acc + this.elapsedSec(order), 0);
                        return Math.round((totalSec / this.orders.length) / 60);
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

        <!-- HEADER OPERACIONAL -->
        <div class="mx-auto max-w-7xl px-3 mb-2">
            <div class="bg-white border border-slate-200 rounded-lg px-3 py-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <span class="font-semibold text-slate-800">Painel</span>
                <span class="font-mono font-bold text-slate-700" x-text="clock"></span>
                <span class="text-slate-500">
                    Pedidos: <strong class="text-slate-700" x-text="totalOrders()"></strong>
                    &nbsp;|&nbsp; Produção: <strong class="text-emerald-600" x-text="inProduction()"></strong>
                    &nbsp;|&nbsp; Tempo: <strong class="text-amber-600"><span x-text="avgMinutes()"></span>min</strong>
                </span>
                <select x-model="statusFilter"
                    @change="applyFilter()"
                        class="ml-auto border border-slate-300 rounded px-2 py-1 text-xs bg-white text-slate-700 focus:border-amber-400 focus:ring-amber-400">
                    <option value="approved">Pago</option>
                    <option value="pending">Aguardando</option>
                    <option value="prepared">Preparado</option>
                </select>
            </div>
        </div>

        <!-- ÁREA PRINCIPAL -->
        <div class="mx-auto max-w-7xl px-3">
            <div class="bg-white border border-slate-200 rounded-lg p-2">

                <template x-if="orders.length === 0">
                    <div class="flex items-center gap-2 px-2 py-3 text-sm text-slate-500">
                        <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-1.5-1.5v-6.731a1.5 1.5 0 01.44-1.06l3.768-3.767a1.5 1.5 0 011.06-.44h5.232a1.5 1.5 0 011.5 1.5v10.5a1.5 1.5 0 01-1.5 1.5H8.25zM12 9.75h3m-3 3h3m-6 3h6" />
                        </svg>
                        <span>Nenhum pedido no momento</span>
                    </div>
                </template>

                <div class="grid gap-2"
                     style="grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));">

                    <template x-for="order in orders" :key="order.id">
                        <article class="bg-white border rounded-lg shadow-sm flex flex-col transition-all duration-150 hover:shadow-md"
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
                                    class="w-full inline-flex items-center justify-center rounded-md px-3 py-2 text-sm font-semibold text-white transition-all duration-150"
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
