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
@endphp
<body class="font-sans antialiased" x-data>
    <div class="min-h-screen bg-gray-100">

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
            <aside class="hidden lg:flex lg:w-72 lg:shrink-0 lg:flex-col border-r border-gray-200 bg-white">
                <div class="h-16 px-5 flex items-center border-b border-gray-100">
                    <p class="text-sm font-black text-gray-900">Painel</p>
                </div>

                <div class="flex-1 overflow-y-auto px-4 py-4 space-y-6">
                    @foreach($sidebarSections as $section)
                    <section>
                        <p class="px-2 text-[11px] font-bold uppercase tracking-wide text-gray-400">{{ $section['title'] }}</p>
                        <div class="mt-2 space-y-1">
                            @foreach($section['items'] as $item)
                            <a href="{{ $item['href'] }}"
                               class="block rounded-md px-3 py-2 text-sm font-medium transition {{ $item['active'] ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-50' }}">
                                {{ $item['label'] }}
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
                <header class="hidden lg:flex h-14 items-center justify-between border-b border-gray-200 bg-white px-5">
                    <div class="text-sm font-semibold text-gray-700">Aplicação</div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-gray-600 hover:text-gray-900">Perfil</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-gray-600 hover:text-gray-900">Sair</button>
                        </form>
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
