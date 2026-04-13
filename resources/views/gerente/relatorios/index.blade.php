{{-- resources/views/gerente/relatorios/index.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">Relatórios</h2>
                <h6 class="mt-0.5 text-[10px] sm:text-xs text-gray-500">resources\views\gerente\relatorios\index.blade.php</h6>
            </div>
        </div>
    </x-slot>

    <div class="py-4" data-reports-page data-reports='@json($data ?? [])'>
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-6 lg:px-8">

            {{-- Filtros --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-5 mb-4 sm:mb-6">
                <form method="GET" class="grid grid-cols-1 sm:grid-cols-6 gap-3">
                    <div class="sm:col-span-2">
                        <x-input-label value="Ano" />
                        <select name="year" class="mt-1 w-full rounded-md border-gray-300">
                            @for($y = now()->year; $y >= now()->year - 5; $y--)
                                <option value="{{ $y }}" @selected(($data['year'] ?? now()->year) == $y)>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label value="Comparar com ano anterior" />
                        <select name="compare" class="mt-1 w-full rounded-md border-gray-300">
                            <option value="1" @selected(($data['compare'] ?? true) == true)>Sim</option>
                            <option value="0" @selected(($data['compare'] ?? true) == false)>Não</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 flex items-end">
                        <x-primary-button class="w-full sm:w-auto justify-center">Aplicar</x-primary-button>
                    </div>
                </form>
            </div>

            {{-- Linha 1: Vendas / Conversão --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-4 sm:mb-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-4 lg:col-span-2">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold">Vendas por mês (R$)</h3>
                        <span class="text-xs text-gray-500" id="salesSub"></span>
                    </div>
                    <div class="relative w-full h-52 sm:h-60 lg:h-72">
                        <canvas id="chartSales" class="absolute inset-0 w-full h-full"></canvas>
                    </div>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold" id="statusTitle">Conversão de pedidos</h3>
                    </div>
                    <div class="relative w-full h-64">
                        <canvas id="chartStatus" class="absolute inset-0 w-full h-full"></canvas>
                    </div>
                </div>
            </div>

            {{-- Linha 2: Margem / Suporte --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-4 sm:mb-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold">Lucro por mês (R$)</h3>
                        <span class="text-xs text-gray-500" id="profitSub"></span>
                    </div>
                    <div class="relative w-full h-60">
                        <canvas id="chartProfit" class="absolute inset-0 w-full h-full"></canvas>
                    </div>
                    <div class="mt-4">
                        <h4 class="text-sm text-gray-600 mb-1">Margem (%) — ano atual</h4>
                        <div class="relative w-full h-36">
                            <canvas id="chartMarginPct" class="absolute inset-0 w-full h-full"></canvas>
                        </div>
                    </div>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold">Suporte por mês</h3>
                        <span class="text-xs text-gray-500">Abertos / Respondidos / Fechados</span>
                    </div>
                    <div class="relative w-full h-64">
                        <canvas id="chartSAC" class="absolute inset-0 w-full h-full"></canvas>
                    </div>
                </div>
            </div>

            {{-- Linha 3: Top Produtos / Top Clientes --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-4 sm:mb-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <h3 class="font-semibold mb-3" id="topProductsTitle">Produtos mais vendidos</h3>
                    <div class="relative w-full h-72">
                        <canvas id="chartTopProducts" class="absolute inset-0 w-full h-full"></canvas>
                    </div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <h3 class="font-semibold mb-3" id="topCustomersTitle">Clientes que mais compram</h3>
                    <div class="relative w-full h-72">
                        <canvas id="chartTopCustomers" class="absolute inset-0 w-full h-full"></canvas>
                    </div>
                </div>
            </div>

            {{-- Linha 4: Clientes --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold">Clientes: cadastrados × compradores × abandonados</h3>
                    <span class="text-xs text-gray-500" id="customersSub"></span>
                </div>
                <div class="relative w-full h-56 sm:h-64">
                    <canvas id="chartCustomers" class="absolute inset-0 w-full h-full"></canvas>
                </div>
            </div>

        </div>
    </div>

</x-app-layout>
