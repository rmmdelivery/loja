{{-- resources/views/layouts/navigation.blade.php --}}
@php
    $displayUnitName = null;
    $firstName = null;
    $managedUnits = collect();
    $managedUnitsBySlug = collect();
    $tenantUnitSlug = null;
    $isProduction = app()->environment('production');
    $tenantBaseDomain = $isProduction
        ? (string) config('tenancy.domains.production', 'ebdsystems.com')
        : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
    $tenantScheme = $isProduction
        ? (string) config('tenancy.schemes.production', 'https')
        : (string) config('tenancy.schemes.development', 'http');
    $tenantPort = $isProduction
        ? config('tenancy.ports.production')
        : config('tenancy.ports.development');
    if (auth()->check()) {
        $fullName = trim((string) auth()->user()->name);
        $firstName = $fullName !== '' ? explode(' ', $fullName)[0] : null;

        if (auth()->user()->hasRole(['gerente', 'desenvolvedor'])) {
            $managedUnits = \App\Models\Unit::query()
                ->where('organization_id', auth()->user()->organization_id)
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'slug']);
            $managedUnitsBySlug = $managedUnits->keyBy('slug');
        }

        $host = \Illuminate\Support\Str::lower((string) request()->getHost());
        $baseDomain = \Illuminate\Support\Str::lower($tenantBaseDomain);
        $subdomain = '';

        if ($host !== $baseDomain && \Illuminate\Support\Str::endsWith($host, '.'.$baseDomain)) {
            $subdomain = substr($host, 0, -strlen('.'.$baseDomain));
        }

        if ($subdomain !== '') {
            $unitSlug = str_contains($subdomain, '_')
                ? explode('_', $subdomain, 2)[1]
                : $subdomain;
            $tenantUnitSlug = $unitSlug;

            $displayUnitName = $managedUnitsBySlug->get($unitSlug)?->name;

            if (! $displayUnitName) {
                $displayUnitName = \App\Models\Unit::query()
                    ->where('organization_id', auth()->user()->organization_id)
                    ->where('slug', $unitSlug)
                    ->value('name');
            }

            if (! $displayUnitName) {
                $displayUnitName = (string) \Illuminate\Support\Str::of($unitSlug)->replace('-', ' ')->title();
            }
        }

        if (! $displayUnitName) {
            $displayUnitName = auth()->user()?->unit?->name;
        }

        if (! $tenantUnitSlug) {
            $tenantUnitSlug = auth()->user()?->unit?->slug;
        }
    }

    $vitrineUrl = url('/vitrine');
    if (! empty($tenantUnitSlug)) {
        $portSuffix = ! empty($tenantPort) ? ":{$tenantPort}" : '';
        $tenantHost = "{$tenantUnitSlug}.{$tenantBaseDomain}";
        $vitrineUrl = "{$tenantScheme}://{$tenantHost}{$portSuffix}/vitrine";
    }
@endphp
<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                    {{-- DESKTOP --}}
                    <div class="hidden sm:flex sm:items-center sm:-my-px space-x-8">
                        {{-- CARRINHO --}}
                        @if(auth()->user()?->hasRole('cliente'))
                        <x-nav-link class="h-16" :href="route('cart.index')" :active="request()->routeIs('cart.*')">Carrinho</x-nav-link>
                        @if(Route::has('cliente.pedidos.index'))
                        <x-nav-link class="h-16" :href="route('cliente.pedidos.index')" :active="request()->routeIs('cliente.pedidos.*')">Meus pedidos</x-nav-link>
                        @endif
                        @if(Route::has('enderecos.index'))
                        <x-nav-link class="h-16" :href="route('enderecos.index')" :active="request()->routeIs('enderecos.*')">Cadastro endereço</x-nav-link>
                        @endif
                        @else
                        {{-- Guest / Staff: com submenu --}}
                        <div x-data="{drop:false}" @mouseenter="drop=true" @mouseleave="drop=false" @click.outside="drop=false" class="relative sm:flex sm:items-center">
                            <x-nav-link class="h-16" :href="route('cart.index')" :active="request()->routeIs('cart.*')" aria-haspopup="true" x-bind:aria-expanded="drop ? 'true' : 'false'">Carrinho</x-nav-link>
                            <div x-cloak x-show="drop" class="absolute left-0 top-full mt-0 w-56 rounded-md bg-white shadow border z-50">
                                <div class="py-1">
                                    @auth
                                    @if(Route::has('cliente.pedidos.index'))
                                    <a href="{{ route('cliente.pedidos.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-50">Meus pedidos</a>
                                    @endif
                                    @if(Route::has('enderecos.index'))
                                    <a href="{{ route('enderecos.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-50">Cadastro endereço</a>
                                    @endif
                                    @else
                                    <a href="{{ route('login', absolute: false) }}" class="block px-4 py-2 text-sm hover:bg-gray-50">Entrar para ver pedidos</a>
                                    @endauth
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- DASHBOARD (staff) --}}
                        @if((auth()->user()?->hasRole('gerente') || auth()->user()?->hasRole('adm') || auth()->user()?->hasRole('producao') || auth()->user()?->hasRole('desenvolvedor')) && Route::has('dashboard'))
                        <x-nav-link class="h-16" :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-nav-link>
                        @endif

                        {{-- ENCOMENDAS (gerente + adm) --}}
                        @if((auth()->user()?->hasRole('gerente') || auth()->user()?->hasRole('adm') || auth()->user()?->hasRole('desenvolvedor')) && Route::has('gerente.pedidos.index'))
                        <x-nav-link class="h-16" :href="route('gerente.pedidos.index')" :active="request()->routeIs('gerente.pedidos.*')">Encomendas</x-nav-link>
                        @endif

                        {{-- ORGANIZAÇÃO (atalhos operacionais) --}}
                        @if(auth()->user()?->hasRole(['gerente','adm','desenvolvedor']))
                        <div x-data="{drop:false}" @mouseenter="drop=true" @mouseleave="drop=false" @click.outside="drop=false" class="relative sm:flex sm:items-center">
                            <x-nav-link class="h-16" :href="route('dashboard')" :active="request()->routeIs('dashboard') || request()->routeIs('gerente.pedidos.*') || request()->routeIs('adm.produtos.*') || request()->routeIs('adm.bebidas.*') || request()->routeIs('adm.catalogo.estrutura.*') || request()->routeIs('adm.produtos.pizza-sizes.*') || request()->routeIs('adm.promocoes.*') || request()->routeIs('adm.combos.*') || request()->routeIs('gerente.relatorios.*') || request()->routeIs('gerente.usuarios.*') || request()->routeIs('gerente.filiais.*') || request()->routeIs('adm.entrega.*') || request()->routeIs('admin.mercado-pago.*')" aria-haspopup="true" x-bind:aria-expanded="drop ? 'true' : 'false'">Organização</x-nav-link>
                            <div x-cloak x-show="drop" class="absolute left-0 top-full mt-0 w-[24rem] rounded-md bg-white shadow border z-50">
                                <div class="grid grid-cols-2 gap-x-5 gap-y-3 p-4 text-sm">
                                    <div class="col-span-2">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-gray-400">Encomendas</p>
                                        <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1">
                                            @if(Route::has('dashboard'))
                                            <a href="{{ route('dashboard') }}" class="text-gray-700 hover:text-gray-900">Dashboard</a>
                                            @endif
                                            @if(Route::has('gerente.pedidos.index'))
                                            <a href="{{ route('gerente.pedidos.index') }}" class="text-gray-700 hover:text-gray-900">Encomendas</a>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-gray-400">Cadastros</p>
                                        <div class="mt-1 space-y-1">
                                            @if(Route::has('adm.entrega.index'))
                                            <a href="{{ route('adm.entrega.index') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar endereço da loja</a>
                                            @endif
                                            @if(Route::has('admin.mercado-pago.index'))
                                            <a href="{{ route('admin.mercado-pago.index') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar Mercado Pago</a>
                                            @endif
                                            @if(Route::has('gerente.usuarios.index'))
                                            <a href="{{ route('gerente.usuarios.index') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar usuários</a>
                                            @endif
                                            @if(Route::has('gerente.filiais.index'))
                                            <a href="{{ route('gerente.filiais.index') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar filiais</a>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-gray-400">Produtos</p>
                                        <div class="mt-1 space-y-1">
                                            @if(Route::has('adm.produtos.index'))
                                            <a href="{{ route('adm.produtos.index') }}" class="block text-gray-700 hover:text-gray-900">Ver catálogo</a>
                                            @endif
                                            @if(Route::has('adm.produtos.create'))
                                            <a href="{{ route('adm.produtos.create') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar produtos</a>
                                            @endif
                                            @if(Route::has('adm.bebidas.index'))
                                            <a href="{{ route('adm.bebidas.index') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar bebidas</a>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-gray-400">Cadastrar opções</p>
                                        <div class="mt-1 space-y-1">
                                            @if(Route::has('adm.catalogo.estrutura.index'))
                                            <a href="{{ route('adm.catalogo.estrutura.index') }}#nova-classe" class="block text-gray-700 hover:text-gray-900">Cadastrar classe</a>
                                            @endif
                                            @if(Route::has('adm.produtos.pizza-sizes.index'))
                                            <a href="{{ route('adm.produtos.pizza-sizes.index') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar variedades</a>
                                            @endif
                                            @if(Route::has('adm.produtos.create'))
                                            <a href="{{ route('adm.produtos.create', ['card' => 'extras']) }}#product-additionals-form" class="block text-gray-700 hover:text-gray-900">Cadastrar adicionais</a>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-gray-400">Promoções</p>
                                        <div class="mt-1 space-y-1">
                                            @if(Route::has('adm.promocoes.edit'))
                                            <a href="{{ route('adm.promocoes.edit') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar promoção</a>
                                            @endif
                                            @if(Route::has('adm.combos.index'))
                                            <a href="{{ route('adm.combos.index') }}" class="block text-gray-700 hover:text-gray-900">Cadastrar combos</a>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-gray-400">Relatório</p>
                                        <div class="mt-1 space-y-1">
                                            @if(Route::has('gerente.relatorios.index') && auth()->user()?->hasRole(['gerente','desenvolvedor']))
                                            <a href="{{ route('gerente.relatorios.index') }}" class="block text-gray-700 hover:text-gray-900">Abrir relatório</a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        @if(auth()->user()?->hasRole('desenvolvedor') && Route::has('adm.saas.organizations.index'))
                        <x-nav-link class="h-16" :href="route('adm.saas.organizations.index')" :active="request()->routeIs('adm.saas.organizations.*')">SaaS</x-nav-link>
                        @endif

                        @if(auth()->user()?->hasRole('desenvolvedor') && Route::has('adm.pizza-builder.images.index'))
                        <x-nav-link class="h-16" :href="route('adm.pizza-builder.images.index')" :active="request()->routeIs('adm.pizza-builder.images.*')">Pizza Builder Img</x-nav-link>
                        @endif

                        {{-- VITRINE (público) --}}
                        <x-nav-link class="h-16" :href="$vitrineUrl" :active="request()->routeIs('vitrine')">Vitrine</x-nav-link>

                    </div>
            </div>

            {{-- PERFIL / LOGIN (direita) --}}
            <div class="hidden sm:flex sm:items-center sm:ms-6 sm:gap-3">
                @auth
                @if(auth()->user()?->hasRole(['adm','gerente','desenvolvedor']) && Route::has('adm.entrega.index'))
                    <a href="{{ route('adm.entrega.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">
                        Endereco da loja
                    </a>
                @endif
                @if(auth()->user()?->hasRole(['adm','gerente','desenvolvedor']) && Route::has('admin.mercado-pago.index'))
                    <a href="{{ route('admin.mercado-pago.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">
                        Mercado Pago
                    </a>
                @endif
                @if(auth()->user()?->hasRole('desenvolvedor') && Route::has('adm.saas.organizations.index'))
                    <a href="{{ route('adm.saas.organizations.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">
                        SaaS
                    </a>
                @endif
                <details class="relative">
                    <summary class="list-none inline-flex cursor-pointer items-center px-3 py-2 text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition" title="Perfil">
                        <span>
                            {{ $firstName ?? auth()->user()?->name }}
                            @if($displayUnitName)
                                <span class="ml-2 text-xs text-gray-500">Unidade: {{ $displayUnitName }}</span>
                            @endif
                        </span>
                        <span class="ms-1">
                            <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </summary>

                    <div class="absolute z-50 mt-2 end-0 w-56 rounded-md bg-white shadow border">
                        <div class="py-1">
                            @if(auth()->user()?->hasRole(['gerente', 'desenvolvedor']) && $managedUnits->count() > 1)
                            <form method="POST" action="{{ route('gerente.lotacao.store') }}" class="px-4 py-2 border-b border-gray-100">
                                @csrf
                                <label for="unit_id_switch_desktop" class="block text-xs text-gray-500 mb-1">Trocar unidade</label>
                                <div class="flex gap-2">
                                    <select id="unit_id_switch_desktop" name="unit_id" class="w-full rounded-md border-gray-300 text-sm" required>
                                        @foreach($managedUnits as $managedUnit)
                                            <option value="{{ $managedUnit->id }}" @selected($managedUnit->name === $displayUnitName)>{{ $managedUnit->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="text-xs font-semibold text-gray-600 hover:text-gray-900">Ir</button>
                                </div>
                            </form>
                            @endif

                            <x-dropdown-link :href="route('profile.edit')">Perfil</x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out">
                                    Sair
                                </button>
                            </form>
                        </div>
                    </div>
                </details>
                @endauth

                @guest
                    <div class="flex items-center gap-3">
                        <a href="{{ route('login', absolute: false) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Entrar</a>
                        @if (Route::has('register'))
                        <a href="https://ebdsystems.com/register" class="text-sm font-semibold text-gray-600 hover:text-gray-900">Cadastrar</a>
                        @endif
                    </div>
                @endguest
            </div>

            {{-- HAMBURGUER (mobile) --}}
            <div class="-mr-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none transition" aria-label="Abrir menu">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- MOBILE --}}
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden" x-data="{ cartOpen:false, catalogOpen:false }">
        <div class="pt-2 pb-3 space-y-1">
            {{-- Carrinho / Meus pedidos / Endereço --}}
            @if(auth()->user()?->hasRole('cliente'))
            <x-responsive-nav-link :href="route('cart.index')" :active="request()->routeIs('cart.*')">Carrinho</x-responsive-nav-link>
            @if(Route::has('cliente.pedidos.index'))
            <x-responsive-nav-link :href="route('cliente.pedidos.index')" :active="request()->routeIs('cliente.pedidos.*')">Meus pedidos</x-responsive-nav-link>
            @endif
            @if(Route::has('enderecos.index'))
            <x-responsive-nav-link :href="route('enderecos.index')" :active="request()->routeIs('enderecos.*')">Cadastro endereço</x-responsive-nav-link>
            @endif
            @else
            {{-- Grupo com submenu (guest/staff) --}}
            <x-responsive-nav-link :href="route('cart.index')" :active="request()->routeIs('cart.*')" @click.prevent="cartOpen=!cartOpen" x-bind:aria-expanded="cartOpen ? 'true' : 'false'">Carrinho</x-responsive-nav-link>
            <div x-show="cartOpen" x-cloak class="pl-4 space-y-1">
                @auth
                @if(Route::has('cliente.pedidos.index'))
                <x-responsive-nav-link :href="route('cliente.pedidos.index')" :active="request()->routeIs('cliente.pedidos.*')">Meus pedidos</x-responsive-nav-link>
                @endif
                @if(Route::has('enderecos.index'))
                <x-responsive-nav-link :href="route('enderecos.index')" :active="request()->routeIs('enderecos.*')">Cadastro endereço</x-responsive-nav-link>
                @endif
                @endauth
            </div>
            @endif

            {{-- Dashboard --}}
            @if((auth()->user()?->hasRole('gerente') || auth()->user()?->hasRole('adm') || auth()->user()?->hasRole('producao') || auth()->user()?->hasRole('desenvolvedor')) && Route::has('dashboard'))
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-responsive-nav-link>
            @endif

            {{-- Encomendas --}}
            @if((auth()->user()?->hasRole('gerente') || auth()->user()?->hasRole('adm') || auth()->user()?->hasRole('desenvolvedor')) && Route::has('gerente.pedidos.index'))
            <x-responsive-nav-link :href="route('gerente.pedidos.index')" :active="request()->routeIs('gerente.pedidos.*')">Encomendas</x-responsive-nav-link>
            @endif

            {{-- Organização (atalhos operacionais) --}}
            @if(auth()->user()?->hasRole(['gerente','adm','desenvolvedor']))
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard') || request()->routeIs('gerente.pedidos.*') || request()->routeIs('adm.produtos.*') || request()->routeIs('adm.bebidas.*') || request()->routeIs('adm.catalogo.estrutura.*') || request()->routeIs('adm.produtos.pizza-sizes.*') || request()->routeIs('adm.promocoes.*') || request()->routeIs('adm.combos.*') || request()->routeIs('gerente.relatorios.*') || request()->routeIs('gerente.usuarios.*') || request()->routeIs('gerente.filiais.*') || request()->routeIs('adm.entrega.*') || request()->routeIs('admin.mercado-pago.*')" @click.prevent="catalogOpen=!catalogOpen" x-bind:aria-expanded="catalogOpen ? 'true' : 'false'">Organização</x-responsive-nav-link>
            <div x-show="catalogOpen" x-cloak class="pl-4 space-y-1">
                <p class="px-3 pt-1 text-[11px] font-bold uppercase tracking-wide text-gray-400">Encomendas</p>
                @if(Route::has('dashboard'))
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-responsive-nav-link>
                @endif
                @if(Route::has('gerente.pedidos.index'))
                <x-responsive-nav-link :href="route('gerente.pedidos.index')" :active="request()->routeIs('gerente.pedidos.*')">Encomendas</x-responsive-nav-link>
                @endif

                <p class="px-3 pt-1 text-[11px] font-bold uppercase tracking-wide text-gray-400">Cadastros</p>
                @if(Route::has('adm.entrega.index'))
                <x-responsive-nav-link :href="route('adm.entrega.index')" :active="request()->routeIs('adm.entrega.*')">Cadastrar endereço da loja</x-responsive-nav-link>
                @endif
                @if(Route::has('admin.mercado-pago.index'))
                <x-responsive-nav-link :href="route('admin.mercado-pago.index')" :active="request()->routeIs('admin.mercado-pago.*')">Cadastrar Mercado Pago</x-responsive-nav-link>
                @endif
                @if(Route::has('gerente.usuarios.index'))
                <x-responsive-nav-link :href="route('gerente.usuarios.index')" :active="request()->routeIs('gerente.usuarios.*')">Cadastrar usuários</x-responsive-nav-link>
                @endif
                @if(Route::has('gerente.filiais.index'))
                <x-responsive-nav-link :href="route('gerente.filiais.index')" :active="request()->routeIs('gerente.filiais.*')">Cadastrar filiais</x-responsive-nav-link>
                @endif

                <p class="px-3 pt-1 text-[11px] font-bold uppercase tracking-wide text-gray-400">Produtos</p>
                @if(Route::has('adm.produtos.index'))
                <x-responsive-nav-link :href="route('adm.produtos.index')" :active="request()->routeIs('adm.produtos.index')">Ver catálogo</x-responsive-nav-link>
                @endif
                @if(Route::has('adm.produtos.create'))
                <x-responsive-nav-link :href="route('adm.produtos.create')" :active="request()->routeIs('adm.produtos.create')">Cadastrar produtos</x-responsive-nav-link>
                @endif
                @if(Route::has('adm.bebidas.index'))
                <x-responsive-nav-link :href="route('adm.bebidas.index')" :active="request()->routeIs('adm.bebidas.*')">Cadastrar bebidas</x-responsive-nav-link>
                @endif

                <p class="px-3 pt-1 text-[11px] font-bold uppercase tracking-wide text-gray-400">Cadastrar opções</p>
                @if(Route::has('adm.catalogo.estrutura.index'))
                <a href="{{ route('adm.catalogo.estrutura.index') }}#nova-classe" class="block ps-3 pe-4 py-2 text-sm text-gray-600 hover:text-gray-800 hover:bg-gray-50">Cadastrar classe</a>
                @endif
                @if(Route::has('adm.produtos.pizza-sizes.index'))
                <x-responsive-nav-link :href="route('adm.produtos.pizza-sizes.index')" :active="request()->routeIs('adm.produtos.pizza-sizes.*')">Cadastrar variedades</x-responsive-nav-link>
                @endif
                @if(Route::has('adm.produtos.create'))
                <a href="{{ route('adm.produtos.create', ['card' => 'extras']) }}#product-additionals-form" class="block ps-3 pe-4 py-2 text-sm text-gray-600 hover:text-gray-800 hover:bg-gray-50">Cadastrar adicionais</a>
                @endif

                <p class="px-3 pt-1 text-[11px] font-bold uppercase tracking-wide text-gray-400">Promoções</p>
                @if(Route::has('adm.promocoes.edit'))
                <x-responsive-nav-link :href="route('adm.promocoes.edit')" :active="request()->routeIs('adm.promocoes.*')">Cadastrar promoção</x-responsive-nav-link>
                @endif
                @if(Route::has('adm.combos.index'))
                <x-responsive-nav-link :href="route('adm.combos.index')" :active="request()->routeIs('adm.combos.*')">Cadastrar combos</x-responsive-nav-link>
                @endif

                <p class="px-3 pt-1 text-[11px] font-bold uppercase tracking-wide text-gray-400">Relatório</p>
                @if(Route::has('gerente.relatorios.index') && auth()->user()?->hasRole(['gerente','desenvolvedor']))
                <x-responsive-nav-link :href="route('gerente.relatorios.index')" :active="request()->routeIs('gerente.relatorios.*')">Abrir relatório</x-responsive-nav-link>
                @endif
            </div>
            @endif

            @if(auth()->user()?->hasRole('desenvolvedor') && Route::has('adm.saas.organizations.index'))
            <x-responsive-nav-link :href="route('adm.saas.organizations.index')" :active="request()->routeIs('adm.saas.organizations.*')">SaaS</x-responsive-nav-link>
            @endif

            @if(auth()->user()?->hasRole('desenvolvedor') && Route::has('adm.pizza-builder.images.index'))
            <x-responsive-nav-link :href="route('adm.pizza-builder.images.index')" :active="request()->routeIs('adm.pizza-builder.images.*')">Pizza Builder Img</x-responsive-nav-link>
            @endif

            {{-- Mercado Pago --}}
            @if(auth()->user()?->hasRole(['adm','gerente','desenvolvedor']) && Route::has('admin.mercado-pago.index'))
            <x-responsive-nav-link :href="route('admin.mercado-pago.index')" :active="request()->routeIs('admin.mercado-pago.*')">Mercado Pago</x-responsive-nav-link>
            @endif

            {{-- Endereço da loja / entrega --}}
            @if(auth()->user()?->hasRole(['adm','gerente','desenvolvedor']) && Route::has('adm.entrega.index'))
            <x-responsive-nav-link :href="route('adm.entrega.index')" :active="request()->routeIs('adm.entrega.*')">Endereco da loja</x-responsive-nav-link>
            @endif

            {{-- Vitrine --}}
            <x-responsive-nav-link :href="$vitrineUrl" :active="request()->routeIs('vitrine')">Vitrine</x-responsive-nav-link>
        </div>

        @auth
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">
                    {{ $firstName ?? auth()->user()?->name }}
                    @if($displayUnitName)
                    <span class="ml-1 text-xs text-gray-500">(Unidade: {{ $displayUnitName }})</span>
                    @endif
                </div>
                <div class="font-medium text-sm text-gray-500">{{ auth()->user()?->email }}</div>
            </div>
            <div class="mt-3 space-y-1">
                @if(auth()->user()?->hasRole(['gerente', 'desenvolvedor']) && $managedUnits->count() > 1)
                <form method="POST" action="{{ route('gerente.lotacao.store') }}" class="px-3 py-2 border-b border-gray-100">
                    @csrf
                    <label for="unit_id_switch_mobile" class="block text-xs text-gray-500 mb-1">Trocar unidade</label>
                    <div class="flex gap-2">
                        <select id="unit_id_switch_mobile" name="unit_id" class="w-full rounded-md border-gray-300 text-sm" required>
                            @foreach($managedUnits as $managedUnit)
                                <option value="{{ $managedUnit->id }}" @selected($managedUnit->name === $displayUnitName)>{{ $managedUnit->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="text-xs font-semibold text-gray-600 hover:text-gray-900">Ir</button>
                    </div>
                </form>
                @endif

                <x-responsive-nav-link :href="route('profile.edit')">Perfil</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 hover:text-gray-800 hover:bg-gray-50 hover:border-gray-300 focus:outline-none transition duration-150 ease-in-out">
                        Sair
                    </button>
                </form>
            </div>
        </div>
        @endauth
    </div>
</nav>
