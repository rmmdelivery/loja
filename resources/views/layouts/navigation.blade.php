{{-- resources/views/layouts/navigation.blade.php --}}
@php
    $displayUnitName = null;
    $firstName = null;
    $managedUnits = collect();
    $managedUnitsBySlug = collect();
    $tenantUnitSlug = null;
    $user = auth()->user();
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

    if ($user) {
        $fullName = trim((string) $user->name);
        $firstName = $fullName !== '' ? explode(' ', $fullName)[0] : null;

        if ($user->hasRole(['gerente', 'desenvolvedor'])) {
            $managedUnits = \App\Models\Unit::query()
                ->where('organization_id', $user->organization_id)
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
                    ->where('organization_id', $user->organization_id)
                    ->where('slug', $unitSlug)
                    ->value('name');
            }

            if (! $displayUnitName) {
                $displayUnitName = (string) \Illuminate\Support\Str::of($unitSlug)->replace('-', ' ')->title();
            }
        }

        if (! $displayUnitName) {
            $displayUnitName = $user?->unit?->name;
        }

        if (! $tenantUnitSlug) {
            $tenantUnitSlug = $user?->unit?->slug;
        }
    }

    $vitrineUrl = url('/vitrine');
    if (! empty($tenantUnitSlug)) {
        $portSuffix = ! empty($tenantPort) ? ":{$tenantPort}" : '';
        $tenantHost = "{$tenantUnitSlug}.{$tenantBaseDomain}";
        $vitrineUrl = "{$tenantScheme}://{$tenantHost}{$portSuffix}/vitrine";
    }

    $isCliente = $user?->hasRole('cliente') ?? false;
    $isStaff = $user?->hasRole(['gerente', 'adm', 'producao', 'desenvolvedor']) ?? false;
    $isOps = $user?->hasRole(['gerente', 'adm', 'desenvolvedor']) ?? false;
    $isDev = $user?->hasRole('desenvolvedor') ?? false;
    $isReports = $user?->hasRole(['gerente', 'desenvolvedor']) ?? false;

    $primaryLinks = [];

    if ($isCliente && Route::has('cart.index')) {
        $primaryLinks[] = ['href' => route('cart.index'), 'label' => 'Carrinho', 'active' => request()->routeIs('cart.*')];
    }

    if ($isCliente && Route::has('cliente.pedidos.index')) {
        $primaryLinks[] = ['href' => route('cliente.pedidos.index'), 'label' => 'Pedidos', 'active' => request()->routeIs('cliente.pedidos.*')];
    }

    if ($isStaff && Route::has('dashboard')) {
        $primaryLinks[] = ['href' => route('dashboard'), 'label' => 'Dashboard', 'active' => request()->routeIs('dashboard')];
    }

    if ($isOps && Route::has('gerente.pedidos.index')) {
        $primaryLinks[] = ['href' => route('gerente.pedidos.index'), 'label' => 'Pedidos', 'active' => request()->routeIs('gerente.pedidos.*')];
    }

    if ($isOps && Route::has('adm.produtos.index')) {
        $primaryLinks[] = ['href' => route('adm.produtos.index'), 'label' => 'Catálogo', 'active' => request()->routeIs('adm.produtos.*') || request()->routeIs('adm.bebidas.*') || request()->routeIs('adm.catalogo.estrutura.*') || request()->routeIs('adm.produtos.pizza-sizes.*') || request()->routeIs('adm.promocoes.*') || request()->routeIs('adm.combos.*')];
    }

    $primaryLinks[] = ['href' => $vitrineUrl, 'label' => 'Vitrine', 'active' => request()->routeIs('vitrine')];

    $menuSections = [];

    if ($isOps) {
        // Operação — aberto por padrão
        $operacao = [];
        if (Route::has('dashboard')) $operacao[] = ['href' => route('dashboard'), 'label' => 'Dashboard', 'active' => request()->routeIs('dashboard')];
        if (Route::has('gerente.pedidos.index')) $operacao[] = ['href' => route('gerente.pedidos.index'), 'label' => 'Pedidos', 'active' => request()->routeIs('gerente.pedidos.*')];
        if (! empty($operacao)) $menuSections[] = ['title' => 'Operação', 'open' => true, 'items' => $operacao];

        // Catálogo — fechado por padrão
        $catalogo = [];
        if (Route::has('adm.produtos.index')) $catalogo[] = ['href' => route('adm.produtos.index'), 'label' => 'Lista Produtos', 'active' => request()->routeIs('adm.produtos.index') || request()->routeIs('adm.produtos.edit') || request()->routeIs('adm.produtos.show')];
        if (Route::has('adm.produtos.create')) $catalogo[] = ['href' => route('adm.produtos.create'), 'label' => 'Novo Produto', 'active' => request()->routeIs('adm.produtos.create')];
        if (Route::has('adm.bebidas.index')) $catalogo[] = ['href' => route('adm.bebidas.index'), 'label' => 'Bebidas', 'active' => request()->routeIs('adm.bebidas.*')];
        if (! empty($catalogo)) $menuSections[] = ['title' => 'Catálogo', 'open' => false, 'items' => $catalogo];

        // Estrutura — fechado por padrão
        $estrutura = [];
        if (Route::has('adm.catalogo.estrutura.index')) $estrutura[] = ['href' => route('adm.catalogo.estrutura.index').'#nova-classe', 'label' => 'Classes', 'active' => request()->routeIs('adm.catalogo.estrutura.*')];
        if (Route::has('adm.produtos.pizza-sizes.index')) $estrutura[] = ['href' => route('adm.produtos.pizza-sizes.index'), 'label' => 'Variedades', 'active' => request()->routeIs('adm.produtos.pizza-sizes.*')];
        if (Route::has('adm.produtos.create')) $estrutura[] = ['href' => route('adm.produtos.create', ['card' => 'extras']).'#product-additionals-form', 'label' => 'Adicionais', 'active' => request()->routeIs('adm.produtos.create')];
        if (! empty($estrutura)) $menuSections[] = ['title' => 'Estrutura', 'open' => false, 'items' => $estrutura];

        // Marketing — fechado por padrão
        $marketing = [];
        if (Route::has('adm.promocoes.edit')) $marketing[] = ['href' => route('adm.promocoes.edit'), 'label' => 'Promoções', 'active' => request()->routeIs('adm.promocoes.*')];
        if (Route::has('adm.combos.index')) $marketing[] = ['href' => route('adm.combos.index'), 'label' => 'Combos', 'active' => request()->routeIs('adm.combos.*')];
        if (! empty($marketing)) $menuSections[] = ['title' => 'Marketing', 'open' => false, 'items' => $marketing];

        // Administração — agrupa Configurações + Relatórios + Sistema, fechado por padrão
        $administracao = [];
        if (Route::has('adm.entrega.index')) $administracao[] = ['href' => route('adm.entrega.index'), 'label' => 'Endereço', 'active' => request()->routeIs('adm.entrega.*')];
        if (Route::has('admin.mercado-pago.index')) $administracao[] = ['href' => route('admin.mercado-pago.index'), 'label' => 'Mercado Pago', 'active' => request()->routeIs('admin.mercado-pago.*')];
        if (Route::has('gerente.usuarios.index')) $administracao[] = ['href' => route('gerente.usuarios.index'), 'label' => 'Usuários', 'active' => request()->routeIs('gerente.usuarios.*')];
        if (Route::has('gerente.filiais.index')) $administracao[] = ['href' => route('gerente.filiais.index'), 'label' => 'Filiais', 'active' => request()->routeIs('gerente.filiais.*')];
        if ($isReports && Route::has('gerente.relatorios.index')) $administracao[] = ['href' => route('gerente.relatorios.index'), 'label' => 'Relatório geral', 'active' => request()->routeIs('gerente.relatorios.*')];
        if ($isDev && Route::has('adm.saas.organizations.index')) $administracao[] = ['href' => route('adm.saas.organizations.index'), 'label' => 'SaaS', 'active' => request()->routeIs('adm.saas.organizations.*')];
        if ($isDev && Route::has('adm.pizza-builder.images.index')) $administracao[] = ['href' => route('adm.pizza-builder.images.index'), 'label' => 'Pizza Builder', 'active' => request()->routeIs('adm.pizza-builder.images.*')];
        if (! empty($administracao)) $menuSections[] = ['title' => 'Administração', 'open' => false, 'items' => $administracao];
    }
@endphp

<nav x-data="{ open: false, appMenu: false, profileOpen: false }" class="bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="h-16 flex items-center justify-between">
            <div class="flex items-center gap-4 min-w-0">
                @if($isOps)
                <button type="button"
                        @click="appMenu = true"
                        class="hidden sm:inline-flex items-center rounded-md border border-gray-200 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Menu
                </button>
                @endif

                <div class="hidden sm:flex items-center gap-5">
                    @foreach($primaryLinks as $link)
                        <a href="{{ $link['href'] }}"
                           class="text-sm font-semibold transition {{ $link['active'] ? 'text-gray-900' : 'text-gray-500 hover:text-gray-900' }}">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="sm:hidden text-sm font-black text-gray-900">Seu Delivery</div>
            </div>

            <div class="hidden sm:flex items-center gap-3">
                @guest
                    <a href="{{ route('login', absolute: false) }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">Entrar</a>
                    @if (Route::has('register'))
                    <a href="https://ebdsystems.com/register" class="text-sm font-semibold text-gray-600 hover:text-gray-900">Cadastro</a>
                    @endif
                @endguest

                @auth
                    <div class="relative" @click.outside="profileOpen=false">
                        <button type="button"
                                @click="profileOpen = !profileOpen"
                                class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-2.5 py-1.5 hover:bg-gray-50">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-gray-900 text-xs font-bold text-white">
                                {{ strtoupper(substr($firstName ?? auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="text-left">
                                <span class="block text-xs font-semibold text-gray-800 leading-tight">{{ $firstName ?? auth()->user()->name }}</span>
                                @if($displayUnitName)
                                <span class="block text-[11px] text-gray-500 leading-tight">{{ $displayUnitName }}</span>
                                @endif
                            </span>
                        </button>

                        <div x-cloak x-show="profileOpen" class="absolute right-0 mt-2 w-64 rounded-md border bg-white shadow-lg z-50">
                            @if(auth()->user()?->hasRole(['gerente', 'desenvolvedor']) && $managedUnits->count() > 1)
                            <form method="POST" action="{{ route('gerente.lotacao.store') }}" class="px-4 py-3 border-b border-gray-100">
                                @csrf
                                <label for="unit_id_switch_desktop" class="block text-xs text-gray-500 mb-1">Trocar unidade</label>
                                <div class="flex items-center gap-2">
                                    <select id="unit_id_switch_desktop" name="unit_id" class="w-full min-w-0 rounded-md border-gray-300 px-3 py-2 pr-8 text-sm" required>
                                        @foreach($managedUnits as $managedUnit)
                                            <option value="{{ $managedUnit->id }}" @selected($managedUnit->name === $displayUnitName)>{{ $managedUnit->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="inline-flex h-9 shrink-0 items-center rounded-md border border-gray-200 px-3 text-xs font-semibold text-gray-700 hover:bg-gray-50">Ir</button>
                                </div>
                            </form>
                            @endif

                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Perfil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-50">Sair</button>
                            </form>
                        </div>
                    </div>
                @endauth
            </div>

            <div class="sm:hidden flex items-center gap-2">
                @if($isOps)
                <button type="button"
                        @click="appMenu = true"
                        class="inline-flex items-center rounded-md border border-gray-200 px-2.5 py-1.5 text-sm font-semibold text-gray-700">
                    Menu
                </button>
                @endif

                <button @click="open = !open" class="p-2 rounded-md text-gray-500 hover:bg-gray-100" aria-label="Abrir menu">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- mobile primario --}}
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-gray-100">
        <div class="px-4 py-3 space-y-2">
            @foreach($primaryLinks as $link)
                <a href="{{ $link['href'] }}" class="block rounded-md px-3 py-2 text-sm font-semibold {{ $link['active'] ? 'bg-gray-900 text-white' : 'text-gray-700 bg-gray-50' }}">
                    {{ $link['label'] }}
                </a>
            @endforeach

            @guest
                <a href="{{ route('login', absolute: false) }}" class="block rounded-md px-3 py-2 text-sm font-semibold text-gray-700 bg-gray-50">Entrar</a>
                @if (Route::has('register'))
                <a href="https://ebdsystems.com/register" class="block rounded-md px-3 py-2 text-sm font-semibold text-gray-700 bg-gray-50">Cadastro</a>
                @endif
            @endguest
        </div>
    </div>

    {{-- painel lateral app-menu --}}
    <div x-cloak x-show="appMenu" class="fixed inset-0 z-50" aria-modal="true" role="dialog">
        <div x-show="appMenu"
             x-transition.opacity.duration.150ms
             class="absolute inset-0 bg-black/40"
             @click="appMenu=false"></div>
        <aside x-show="appMenu"
               x-transition:enter="transform transition ease-out duration-200"
               x-transition:enter-start="-translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transform transition ease-in duration-150"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="-translate-x-full"
               class="absolute inset-y-0 left-0 w-full max-w-64 bg-slate-950 shadow-2xl overflow-y-auto">
            <div class="sticky top-0 bg-slate-950 border-b border-slate-800 px-4 py-3 flex items-center justify-between">
                <div>
                    <p class="text-sm font-black text-white">Painel</p>
                    <p class="text-xs text-slate-400">Atalhos operacionais</p>
                </div>
                <button type="button" @click="appMenu=false" class="rounded-md p-2 text-slate-400 hover:bg-white/5" aria-label="Fechar menu">✕</button>
            </div>

            <div class="p-3.5 space-y-4">
                @foreach($menuSections as $section)
                    <section x-data="{ open: {{ $section['open'] ? 'true' : 'false' }} }">
                        <button type="button"
                                @click="open = !open"
                                class="flex w-full items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-400 hover:text-slate-200 transition-colors px-1 py-0.5 rounded">
                            <span>{{ $section['title'] }}</span>
                            <span x-text="open ? '▼' : '►'" class="text-[8px]"></span>
                        </button>
                        <div x-show="open"
                             x-collapse
                             class="mt-1.5 space-y-0.5">
                            @foreach($section['items'] as $item)
                                <a href="{{ $item['href'] }}"
                                   class="block rounded-md px-2.5 py-1.5 text-sm font-medium transition-all duration-150 {{ $item['active'] ? 'bg-white/10 text-white ring-1 ring-inset ring-white/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                @auth
                    @if(auth()->user()?->hasRole(['gerente', 'desenvolvedor']) && $managedUnits->count() > 1)
                    <section>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Multiunidade</p>
                        <form method="POST" action="{{ route('gerente.lotacao.store') }}" class="mt-1.5 rounded-md border border-slate-700 p-2.5">
                            @csrf
                            <label for="unit_id_switch_sidebar" class="block text-xs text-slate-400 mb-1">Trocar unidade</label>
                            <div class="flex items-center gap-2">
                                <select id="unit_id_switch_sidebar" name="unit_id" class="w-full min-w-0 rounded-md border-gray-300 px-3 py-2 pr-8 text-sm" required>
                                    @foreach($managedUnits as $managedUnit)
                                        <option value="{{ $managedUnit->id }}" @selected($managedUnit->name === $displayUnitName)>{{ $managedUnit->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="inline-flex h-9 shrink-0 items-center rounded-md border border-slate-600 px-3 text-xs font-semibold text-slate-200 hover:bg-white/10">Ir</button>
                            </div>
                        </form>
                    </section>
                    @endif
                @endauth
            </div>
        </aside>
    </div>
</nav>
