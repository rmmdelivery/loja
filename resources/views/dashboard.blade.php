<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">KDS • Cozinha</h2>
                <p class="text-xs text-gray-500">Operação em tempo real</p>
            </div>

            <a href="{{ route('adm.entrega.index') }}"
               class="w-full sm:w-auto text-center inline-flex justify-center items-center rounded-lg bg-orange-500 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-600 transition">
                Configuração de entrega
            </a>
        </div>
    </x-slot>

    <div class="py-3 sm:py-4" x-data="kds" x-cloak>
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('kds', () => ({
                    orders: {{ Js::from($kdsOrders) }},
                    statusFilter: {{ Js::from($statusFilter ?? 'paid') }},
                    pollUrl: '{{ route("dashboard.kds") }}',
                    clock: '',
                    _tick: 0,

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
                        const u = this.urgency(order);
                        if (u === 'critical') return 'border-red-600 bg-red-950/40';
                        if (u === 'warning') return 'border-yellow-500 bg-yellow-950/20';
                        return 'border-gray-700 bg-gray-900';
                    },

                    idClasses(order) {
                        const u = this.urgency(order);
                        if (u === 'critical') return 'text-red-400';
                        if (u === 'warning') return 'text-yellow-300';
                        return 'text-green-400';
                    },

                    timerClasses(order) {
                        const u = this.urgency(order);
                        if (u === 'critical') return 'text-red-400';
                        if (u === 'warning') return 'text-yellow-300';
                        return 'text-green-400';
                    },

                    fmtTime(iso) {
                        if (!iso) return '-';
                        return new Date(iso).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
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
                }));
            });
        </script>

        <div class="mx-auto max-w-7xl px-2 sm:px-4">
            <div class="rounded-xl sm:rounded-2xl border border-gray-800 bg-black text-white shadow-xl">

                <!-- HEADER -->
                <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-4 sm:px-6 py-3 sm:py-4 border-b border-gray-800 bg-gray-950">

                    <div class="flex items-center justify-between w-full sm:w-auto">
                        <div class="flex items-center gap-2">
                            <span class="text-orange-400 text-lg sm:text-xl">🔥</span>
                            <span class="font-bold uppercase text-xs sm:text-sm tracking-wide">Cozinha</span>
                        </div>

                        <!-- relógio no mobile -->
                        <div class="sm:hidden text-xl font-mono font-bold" x-text="clock"></div>
                    </div>

                    <!-- relógio desktop -->
                    <div class="hidden sm:block text-3xl font-mono font-extrabold tracking-wider" x-text="clock"></div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <select x-model="statusFilter"
                                @change="poll(true)"
                                class="w-full sm:w-auto bg-gray-800 border border-gray-700 rounded-md px-2 py-2 sm:py-1 text-xs sm:text-sm text-white">
                            <option value="paid">Pago</option>
                            <option value="pending">Pendente</option>
                        </select>
                    </div>
                </header>

                <!-- INFO -->
                <div class="px-4 sm:px-6 py-2 text-xs text-gray-400 border-b border-gray-800 bg-gray-950">
                    Pedidos:
                    <span class="text-white font-bold" x-text="orders.length"></span>
                </div>

                <!-- GRID -->
                <main class="p-3 sm:p-5">
                    <template x-if="orders.length === 0">
                        <div class="flex items-center justify-center h-40 sm:h-64 text-gray-600 text-sm">
                            Nenhum pedido encontrado
                        </div>
                    </template>

                    <div class="grid gap-3 sm:gap-5"
                         style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));">

                        <template x-for="order in orders" :key="order.id">
                            <article class="rounded-lg sm:rounded-xl border-2 flex flex-col overflow-hidden"
                                     :class="cardClasses(order)">

                                <!-- topo -->
                                <div class="px-3 sm:px-4 py-2 sm:py-3 flex justify-between items-start">
                                    <div>
                                        <div class="text-xl sm:text-2xl font-black"
                                             :class="idClasses(order)"
                                             x-text="'#' + order.id"></div>

                                        <div class="text-xs sm:text-sm text-gray-300 mt-1 font-medium"
                                             x-text="order.customer_name"></div>
                                    </div>

                                    <div class="text-[10px] sm:text-xs text-gray-500"
                                         x-text="fmtTime(order.arrived_at)"></div>
                                </div>

                                <div class="h-px bg-gray-800"></div>

                                <!-- itens -->
                                <ul class="px-3 sm:px-4 py-2 sm:py-3 space-y-1 text-xs sm:text-sm flex-1">
                                    <template x-for="(item, idx) in order.items" :key="idx">
                                        <li class="flex gap-2">
                                            <span class="text-gray-400 font-mono w-7 text-right"
                                                  x-text="item.qty + 'x'"></span>
                                            <span class="text-white font-semibold"
                                                  x-text="item.name"></span>
                                        </li>
                                    </template>
                                </ul>

                                <div class="h-px bg-gray-800"></div>

                                <!-- tempo -->
                                <div class="px-3 sm:px-4 py-2 sm:py-3 flex items-center justify-between">
                                    <span class="text-[10px] sm:text-xs text-gray-500">Tempo</span>

                                    <span class="text-base sm:text-lg font-mono font-extrabold"
                                          :class="timerClasses(order)"
                                          x-text="elapsed(order)"></span>
                                </div>

                            </article>
                        </template>

                    </div>
                </main>
            </div>
        </div>
    </div>
</x-app-layout>
