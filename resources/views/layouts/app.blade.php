<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=AW-784388007"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', 'AW-784388007');
    </script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    $showAppShell = empty($hideNav) && $user && $user->hasRole(['gerente', 'adm', 'producao', 'desenvolvedor']);
    $vitrineUrl = url('/vitrine');

    $sidebarSections = [];
    if ($showAppShell) {
        $operacao = [];
        if (Route::has('dashboard')) {
            $operacao[] = ['label' => 'Dashboard', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')];
        }
        if (Route::has('gerente.pedidos.index')) {
            $operacao[] = ['label' => 'Encomendas', 'href' => route('gerente.pedidos.index'), 'active' => request()->routeIs('gerente.pedidos.*')];
        }
        if (!empty($operacao)) {
            $sidebarSections[] = ['title' => 'Operação', 'items' => $operacao];
        }

        $catalogo = [];
        if (Route::has('adm.produtos.index')) {
            $catalogo[] = ['label' => 'Produtos', 'href' => route('adm.produtos.index'), 'active' => request()->routeIs('adm.produtos.*')];
        }
        if (Route::has('adm.bebidas.index')) {
            $catalogo[] = ['label' => 'Bebidas', 'href' => route('adm.bebidas.index'), 'active' => request()->routeIs('adm.bebidas.*')];
        }
        if (Route::has('adm.catalogo.estrutura.index')) {
            $catalogo[] = ['label' => 'Classes', 'href' => route('adm.catalogo.estrutura.index').'#nova-classe', 'active' => request()->routeIs('adm.catalogo.estrutura.*')];
        }
        if (Route::has('adm.produtos.create')) {
            $catalogo[] = ['label' => 'Adicionais', 'href' => route('adm.produtos.create', ['card' => 'extras']).'#product-additionals-form', 'active' => request()->routeIs('adm.produtos.create')];
        }
        if (Route::has('adm.produtos.pizza-sizes.index')) {
            $catalogo[] = ['label' => 'Variedades', 'href' => route('adm.produtos.pizza-sizes.index'), 'active' => request()->routeIs('adm.produtos.pizza-sizes.*')];
        }
        if (!empty($catalogo)) {
            $sidebarSections[] = ['title' => 'Catálogo', 'items' => $catalogo];
        }

        $marketing = [];
        if (Route::has('adm.promocoes.edit')) {
            $marketing[] = ['label' => 'Promoções', 'href' => route('adm.promocoes.edit'), 'active' => request()->routeIs('adm.promocoes.*')];
        }
        if (Route::has('adm.combos.index')) {
            $marketing[] = ['label' => 'Combos', 'href' => route('adm.combos.index'), 'active' => request()->routeIs('adm.combos.*')];
        }
        if (Route::has('vitrine')) {
            $marketing[] = ['label' => 'Vitrine', 'href' => $vitrineUrl, 'active' => request()->routeIs('vitrine')];
        }
        if (!empty($marketing)) {
            $sidebarSections[] = ['title' => 'Marketing', 'items' => $marketing];
        }

        $config = [];
        if (Route::has('admin.mercado-pago.index')) {
            $config[] = ['label' => 'Mercado Pago', 'href' => route('admin.mercado-pago.index'), 'active' => request()->routeIs('admin.mercado-pago.*')];
        }
        if (Route::has('adm.entrega.index')) {
            $config[] = ['label' => 'Endereço', 'href' => route('adm.entrega.index'), 'active' => request()->routeIs('adm.entrega.*')];
        }
        if (Route::has('gerente.usuarios.index')) {
            $config[] = ['label' => 'Usuários', 'href' => route('gerente.usuarios.index'), 'active' => request()->routeIs('gerente.usuarios.*')];
        }
        if (Route::has('gerente.filiais.index')) {
            $config[] = ['label' => 'Filiais', 'href' => route('gerente.filiais.index'), 'active' => request()->routeIs('gerente.filiais.*')];
        }
        if (!empty($config)) {
            $sidebarSections[] = ['title' => 'Configurações', 'items' => $config];
        }

        if ($user->hasRole(['gerente', 'desenvolvedor']) && Route::has('gerente.relatorios.index')) {
            $sidebarSections[] = [
                'title' => 'Relatórios',
                'items' => [
                    ['label' => 'Relatório geral', 'href' => route('gerente.relatorios.index'), 'active' => request()->routeIs('gerente.relatorios.*')],
                ],
            ];
        }

        if ($user->hasRole('desenvolvedor')) {
            $sistema = [];
            if (Route::has('adm.saas.organizations.index')) {
                $sistema[] = ['label' => 'SaaS', 'href' => route('adm.saas.organizations.index'), 'active' => request()->routeIs('adm.saas.organizations.*')];
            }
            if (Route::has('adm.pizza-builder.images.index')) {
                $sistema[] = ['label' => 'Pizza Builder', 'href' => route('adm.pizza-builder.images.index'), 'active' => request()->routeIs('adm.pizza-builder.images.*')];
            }
            if (!empty($sistema)) {
                $sidebarSections[] = ['title' => 'Sistema', 'items' => $sistema];
            }
        }
    }

    $sidebarUnitName = $user?->unit?->name;

    $routeLabels = [
        'dashboard'                      => 'Dashboard',
        'gerente.pedidos.index'          => 'Encomendas',
        'gerente.pedidos.show'           => 'Encomenda',
        'adm.produtos.index'             => 'Produtos',
        'adm.produtos.create'            => 'Novo produto',
        'adm.produtos.edit'              => 'Editar produto',
        'adm.bebidas.index'              => 'Bebidas',
        'adm.catalogo.estrutura.index'   => 'Classes',
        'adm.produtos.pizza-sizes.index' => 'Variedades',
        'adm.promocoes.edit'             => 'Promoções',
        'adm.combos.index'               => 'Combos',
        'adm.entrega.index'              => 'Endereço',
        'admin.mercado-pago.index'       => 'Mercado Pago',
        'gerente.usuarios.index'         => 'Usuários',
        'gerente.filiais.index'          => 'Filiais',
        'gerente.relatorios.index'       => 'Relatórios',
        'adm.saas.organizations.index'   => 'SaaS',
        'adm.pizza-builder.images.index' => 'Pizza Builder',
    ];
    $sidebarPageTitle = $routeLabels[Route::currentRouteName() ?? ''] ?? 'Painel';

    $sidebarIcons = [
        'Dashboard'       => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
        'Encomendas'      => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
        'Produtos'        => 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
        'Bebidas'         => 'M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1 1 .03 2.798-1.332 2.798H4.13c-1.363 0-2.333-1.798-1.332-2.798L4.5 15.3',
        'Classes'         => 'M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3zM6 6h.008v.008H6V6z',
        'Variedades'      => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
        'Adicionais'      => 'M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'Promoções'       => 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z',
        'Combos'          => 'M6.429 9.75L2.25 12l4.179 2.25m0-4.5l5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0l4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0l-5.571 3-5.571-3',
        'Vitrine'         => 'M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z',
        'Mercado Pago'    => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
        'Endereço'        => 'M15 10.5a3 3 0 11-6 0 3 3 0 016 0zM19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z',
        'Usuários'        => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'Filiais'         => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z',
        'Relatório geral' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'SaaS'            => 'M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7m0 0a3 3 0 01-3 3m0 3h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008zm-3 6h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008z',
        'Pizza Builder'   => 'M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z',
    ];
@endphp
<body class="font-sans antialiased" x-data="{ sidebarExpanded: false }">
    <div class="min-h-screen bg-slate-50">

        {{-- Navegação padrão: mobile para staff com app-shell e completa para os demais --}}
        @if(empty($hideNav) && $showAppShell)
        <div class="sticky top-0 z-40 lg:hidden">
            @include('layouts.navigation')
        </div>
        @elseif(empty($hideNav))
        <div class="sticky top-0 z-40">
            @include('layouts.navigation')
        </div>
        @endif

        <div class="{{ $showAppShell ? 'lg:flex lg:min-h-screen' : '' }}">
            @if($showAppShell)
            <aside class="hidden lg:flex lg:shrink-0 lg:flex-col border-r border-slate-800 bg-slate-950 transition-all duration-200"
                   :class="sidebarExpanded ? 'lg:w-56' : 'lg:w-16'">
                <div class="h-12 px-3 flex items-center border-b border-slate-800"
                     :class="sidebarExpanded ? 'justify-between gap-2' : 'justify-center'">
                    <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded bg-amber-400/90">
                        <svg class="h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z"/>
                        </svg>
                    </div>
                    <div x-show="sidebarExpanded" x-transition.opacity.duration.150ms class="min-w-0 flex-1">
                        <p class="text-xs font-black text-white leading-tight truncate">Seu Delivery</p>
                        @if($sidebarUnitName)
                        <p class="text-[10px] text-slate-400 leading-tight truncate">{{ $sidebarUnitName }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto px-3 py-3 space-y-4">
                    @foreach($sidebarSections as $section)
                    <section>
                        <p x-show="sidebarExpanded" x-transition.opacity.duration.150ms class="px-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $section['title'] }}</p>
                        <div class="mt-1.5 space-y-0.5">
                            @foreach($section['items'] as $item)
                            <a href="{{ $item['href'] }}"
                               class="group relative flex items-center rounded-md px-2.5 py-1.5 text-sm font-medium transition-all duration-150 {{ $item['active'] ? 'bg-white/10 text-white ring-1 ring-inset ring-white/20 shadow-[0_0_0_1px_rgba(251,191,36,0.18)]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}"
                               :class="sidebarExpanded ? 'gap-2.5 justify-start' : 'justify-center'"
                               title="{{ $item['label'] }}"
                               aria-label="{{ $item['label'] }}">
                                @if($item['active'])
                                <span class="absolute left-0 top-1/2 h-5 w-0.5 -translate-y-1/2 rounded-r bg-amber-300"></span>
                                @endif
                                @if(isset($sidebarIcons[$item['label']]))
                                <svg class="h-[18px] w-[18px] shrink-0 opacity-90" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $sidebarIcons[$item['label']] }}"/>
                                </svg>
                                @endif
                                <span x-show="sidebarExpanded" x-transition.opacity.duration.150ms>{{ $item['label'] }}</span>
                            </a>
                            @endforeach
                        </div>
                    </section>
                    @endforeach
                </div>
            </aside>
            @endif

            <div class="min-w-0 flex-1 flex flex-col">
                @if($showAppShell)
                <header class="hidden lg:flex h-12 items-center justify-between border-b border-slate-200 bg-white px-5 shadow-[0_1px_0_rgba(15,23,42,0.04)]">
                    <div class="flex items-center gap-2.5">
                        <div class="flex flex-col leading-tight">
                        <span class="text-sm font-semibold text-slate-900">Central</span>
                        <span class="text-[11px] text-slate-500">Painel operacional em tempo real</span>
                        </div>
                        <button type="button"
                                @click="sidebarExpanded = !sidebarExpanded"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                                :aria-label="sidebarExpanded ? 'Esconder menu' : 'Expandir menu'"
                                :title="sidebarExpanded ? 'Esconder menu' : 'Expandir menu'">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/>
                            </svg>
                        </button>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="flex items-center gap-1.5 text-xs text-slate-400">
                            <span x-data="{t:''}" x-init="t=new Date().toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'});setInterval(()=>t=new Date().toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'}),30000)" x-text="t" class="tabular-nums"></span>
                            @if($sidebarUnitName)
                            <span aria-hidden="true">·</span>
                            <span class="font-medium text-slate-600">{{ $sidebarUnitName }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-slate-600 transition-colors duration-150 hover:text-slate-900">Perfil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="text-xs font-semibold text-slate-600 transition-colors duration-150 hover:text-slate-900">Sair</button>
                            </form>
                        </div>
                    </div>
                </header>
                @endif

                {{-- Header opcional (por página) --}}
                @isset($header)
                    <header class="bg-white shadow-sm">
                        <div class="max-w-7xl mx-auto py-2 px-4 sm:py-3 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                {{-- Conteúdo principal --}}
                <main class="flex-grow pb-6 sm:pb-8">
                    @isset($slot)
                        {{ $slot }}
                    @else
                        @yield('content')
                    @endisset
                </main>
            </div>
        </div>

        @auth
            @if(auth()->user()->must_change_password)
                <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4">
                    <div class="w-full max-w-md rounded-xl bg-white shadow-2xl">
                        <div class="border-b px-6 py-4">
                            <h3 class="text-lg font-semibold text-gray-900">Troca obrigatoria de senha</h3>
                            <p class="mt-1 text-sm text-gray-600">Este e seu primeiro acesso. Defina uma nova senha para continuar.</p>
                        </div>

                        <form method="POST" action="{{ route('first-access.password.update') }}" class="space-y-4 px-6 py-5">
                            @csrf

                            <div>
                                <label for="first_access_password" class="block text-sm font-medium text-gray-700">Nova senha</label>
                                <input id="first_access_password" type="password" name="password" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required autocomplete="new-password">
                            </div>

                            <div>
                                <label for="first_access_password_confirmation" class="block text-sm font-medium text-gray-700">Confirmar nova senha</label>
                                <input id="first_access_password_confirmation" type="password" name="password_confirmation" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required autocomplete="new-password">
                            </div>

                            @if ($errors->has('password'))
                                <p class="text-sm text-red-600">{{ $errors->first('password') }}</p>
                            @endif

                            <div class="pt-2">
                                <button type="submit" class="inline-flex w-full items-center justify-center text-sm font-semibold text-gray-600 hover:text-gray-900">
                                    Salvar nova senha
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endauth

    </div>
</body>
</html>
