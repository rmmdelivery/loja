<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seu delivery, suas regras, seu lucro</title>
    <meta name="description" content="Pare de pagar comissões. Crie seu próprio canal de pedidos online com pagamento integrado e entregas automatizadas.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --brand-dark: #0F172A;
            --brand-red: #DC2626;
            --brand-green: #16A34A;
            --brand-base: #F8FAFC;
        }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .gradient-hero {
            background: linear-gradient(135deg, #0F172A 0%, #1E3A5F 55%, #0F2C4A 100%);
        }
        .gradient-close {
            background: linear-gradient(135deg, #0F172A 0%, #1a2744 100%);
        }
        .badge-float {
            animation: floatY 3s ease-in-out infinite;
        }
        .badge-float-delay {
            animation: floatY 3s ease-in-out infinite 1s;
        }
        .badge-float-delay2 {
            animation: floatY 3s ease-in-out infinite 2s;
        }
        @keyframes floatY {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }
        .step-line {
            background: linear-gradient(90deg, #DC2626, #DC262680);
        }
    </style>
</head>
<body class="antialiased" style="background: #F8FAFC; color: #0F172A;">

{{-- ═══════════════════════════════════════════
     NAVBAR
═══════════════════════════════════════════ --}}
<header class="sticky top-0 z-50 bg-white/90 backdrop-blur border-b border-slate-100 shadow-sm">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 flex items-center justify-between h-16">
        <span class="text-xl font-extrabold tracking-tight" style="color: #0F172A;">🍕</span>
        <nav class="hidden sm:flex items-center gap-6 text-sm font-medium text-slate-600">
            <a href="#como-funciona" class="hover:text-red-600 transition">Como funciona</a>
            <a href="#beneficios" class="hover:text-red-600 transition">Benefícios</a>
            <a href="#comparativo" class="hover:text-red-600 transition">Comparativo</a>
        </nav>
        <div class="flex items-center gap-2">
            @if(Route::has('login'))
                <a href="{{ route('login') }}"
                   class="hidden sm:inline-flex text-sm font-semibold text-slate-700 hover:text-red-600 transition px-3 py-2">
                    Entrar
                </a>
            @endif
            @if(Route::has('register'))
                <a href="{{ route('register') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-extrabold text-white shadow-md transition hover:opacity-90 active:scale-95"
                   style="background: #DC2626;">
                    Criar meu cardápio
                </a>
            @endif
        </div>
    </div>
</header>

{{-- ═══════════════════════════════════════════
     HERO
═══════════════════════════════════════════ --}}
<section class="gradient-hero relative overflow-hidden text-white">
    {{-- Decoração de fundo --}}
    <div class="pointer-events-none absolute -top-32 -right-32 h-[600px] w-[600px] rounded-full opacity-10"
         style="background: radial-gradient(circle, #DC2626, transparent 70%);"></div>
    <div class="pointer-events-none absolute bottom-0 -left-20 h-80 w-80 rounded-full opacity-10"
         style="background: radial-gradient(circle, #3B82F6, transparent 70%);"></div>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-24 lg:py-28">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">

            {{-- Conteúdo --}}
            <div class="order-2 lg:order-1">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-blue-200 mb-6">
                    🚀 Plataforma para pizzarias independentes
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-[1.1] tracking-tight">
                    Venda direto pelo WhatsApp<br>
                    e pare de perder até <span style="color: #DC2626;">30%</span><br>
                    em taxas
                </h1>

                <p class="mt-6 text-lg sm:text-xl text-slate-300 leading-relaxed max-w-lg">
                    Transforme sua pizzaria em seu próprio canal de vendas com pedidos online, entregas automatizadas e pagamentos integrados.
                </p>

                {{-- CTA duplo --}}
                <div class="mt-8 flex flex-wrap gap-3">
                    @if(Route::has('register'))
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center gap-2 rounded-2xl px-7 py-4 text-base font-extrabold text-white shadow-xl transition hover:opacity-90 hover:scale-105 active:scale-100"
                           style="background: #DC2626; box-shadow: 0 8px 24px rgba(220,38,38,0.4);">
                            Criar meu cardápio agora
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
                            </svg>
                        </a>
                    @endif
                    <a href="#como-funciona"
                       class="inline-flex items-center gap-2 rounded-2xl border border-white/30 bg-white/10 px-7 py-4 text-base font-bold text-white backdrop-blur transition hover:bg-white/20">
                        Ver como funciona
                    </a>
                </div>

                {{-- Micro prova --}}
                <div class="mt-8 flex flex-wrap gap-4 text-sm font-medium text-slate-300">
                    <span class="flex items-center gap-1.5">
                        <span class="text-green-400">✔</span> Só 3% por pedido
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="text-green-400">✔</span> Configuração rápida
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="text-green-400">✔</span> Seus clientes são seus
                    </span>
                </div>
            </div>

            {{-- Mockup com badges --}}
            <div class="order-1 lg:order-2 relative flex justify-center lg:justify-end">
                {{-- Tela principal --}}
                <div class="relative w-[280px] sm:w-[320px]">
                    <div class="rounded-[28px] overflow-hidden shadow-2xl ring-1 ring-white/20"
                         style="background: #1E293B;">
                        {{-- Barra de status simulada --}}
                        <div class="flex items-center justify-between px-5 py-3 border-b border-white/10">
                            <div class="flex gap-1.5">
                                <div class="h-2.5 w-2.5 rounded-full bg-red-500"></div>
                                <div class="h-2.5 w-2.5 rounded-full bg-yellow-400"></div>
                                <div class="h-2.5 w-2.5 rounded-full bg-green-500"></div>
                            </div>
                            <span class="text-[10px] text-slate-400 font-mono">pizzaria.cardapio.link</span>
                        </div>
                        {{-- Conteúdo mockup --}}
                        <div class="p-4 space-y-3">
                            <div class="rounded-xl p-3" style="background: #DC2626;">
                                <p class="text-[11px] font-bold text-white">🔥 Promoção do dia</p>
                                <p class="text-lg font-extrabold text-white mt-0.5">Pizza Calabresa</p>
                                <p class="text-[11px] text-red-200 mt-0.5">Grande + Coca-Cola 2L</p>
                                <p class="text-xl font-black text-white mt-1">R$ 59,90</p>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div class="rounded-xl p-2.5 bg-white/10">
                                    <div class="h-10 w-10 rounded-lg bg-white/20 mb-2"></div>
                                    <p class="text-[10px] font-bold text-white">Margherita</p>
                                    <p class="text-[11px] text-green-400 font-bold">R$ 42,00</p>
                                </div>
                                <div class="rounded-xl p-2.5 bg-white/10">
                                    <div class="h-10 w-10 rounded-lg bg-white/20 mb-2"></div>
                                    <p class="text-[10px] font-bold text-white">Frango</p>
                                    <p class="text-[11px] text-green-400 font-bold">R$ 44,00</p>
                                </div>
                            </div>
                            <div class="rounded-xl p-2.5" style="background: #16A34A;">
                                <p class="text-[10px] font-bold text-white">🛒 Fechar pedido (2 itens)</p>
                                <p class="text-[11px] text-green-200 font-semibold">Total: R$ 101,90</p>
                            </div>
                        </div>
                    </div>

                    {{-- Painel admin ao lado --}}
                    <div class="absolute -right-16 top-8 w-36 rounded-2xl overflow-hidden shadow-xl ring-1 ring-white/20 hidden sm:block"
                         style="background: #0F172A;">
                        <div class="px-3 py-2 border-b border-white/10">
                            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Pedidos hoje</p>
                        </div>
                        <div class="p-2.5 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[9px] text-slate-300">#0042</span>
                                <span class="rounded-full px-1.5 py-0.5 text-[8px] font-bold" style="background:#16A34A20; color: #16A34A;">Pago</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-[9px] text-slate-300">#0041</span>
                                <span class="rounded-full px-1.5 py-0.5 text-[8px] font-bold" style="background:#DC262620; color: #DC2626;">Preparo</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-[9px] text-slate-300">#0040</span>
                                <span class="rounded-full px-1.5 py-0.5 text-[8px] font-bold" style="background:#3B82F620; color: #93C5FD;">Entrega</span>
                            </div>
                            <div class="mt-2 pt-2 border-t border-white/10">
                                <p class="text-[9px] text-slate-400">Receita do dia</p>
                                <p class="text-sm font-extrabold text-white">R$ 1.247</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Badges flutuantes --}}
                <div class="badge-float absolute -left-4 top-12 rounded-2xl bg-white px-3 py-2 shadow-xl ring-1 ring-slate-100 hidden sm:block">
                    <p class="text-[10px] font-extrabold" style="color: #16A34A;">✓ Taxa mínima</p>
                    <p class="text-[9px] text-slate-500">muito abaixo do mercado</p>
                </div>
                <div class="badge-float-delay absolute -left-4 bottom-20 rounded-2xl bg-white px-3 py-2 shadow-xl ring-1 ring-slate-100 hidden sm:block">
                    <p class="text-[10px] font-extrabold text-slate-800">📱 WhatsApp</p>
                    <p class="text-[9px] text-slate-500">integrado</p>
                </div>
                <div class="badge-float-delay2 absolute right-0 bottom-6 rounded-2xl bg-white px-3 py-2 shadow-xl ring-1 ring-slate-100 hidden sm:block">
                    <p class="text-[10px] font-extrabold text-slate-800">⚡ Pix</p>
                    <p class="text-[9px] text-slate-500">integrado</p>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     TRUST STRIP
═══════════════════════════════════════════ --}}
<section class="bg-white border-y border-slate-100 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <div class="grid sm:grid-cols-3 gap-4 text-left sm:text-center">
            <div class="rounded-2xl p-4 ring-1 ring-slate-100" style="background: #F8FAFC;">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Economia real</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900">Taxas até 10x menores que apps</p>
            </div>
            <div class="rounded-2xl p-4 ring-1 ring-slate-100" style="background: #F8FAFC;">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Canal direto</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900">Pedidos diretos pelo WhatsApp</p>
            </div>
            <div class="rounded-2xl p-4 ring-1 ring-slate-100" style="background: #F8FAFC;">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Foco</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900">Plataforma para pizzarias independentes</p>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     DOR
═══════════════════════════════════════════ --}}
<section class="py-20 sm:py-24" style="background: #F8FAFC;">
    <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-14">
            <span class="inline-block rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider text-red-600 mb-4"
                  style="background: #FEF2F2;">
                O problema
            </span>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight" style="color: #0F172A;">
                Quanto você perde em taxas<br class="hidden sm:block"> todo mês?
            </h2>
            <p class="mt-4 text-lg text-slate-500 max-w-xl mx-auto">
                Cada pedido pelo aplicativo é parte do seu lucro indo embora — sem você perceber.
            </p>
        </div>

        <div class="grid sm:grid-cols-3 gap-6">
            {{-- Card 1 --}}
            <div class="rounded-3xl bg-white p-8 shadow-sm ring-1 ring-slate-100 hover:shadow-md transition">
                <div class="h-12 w-12 rounded-2xl flex items-center justify-center text-2xl mb-5"
                     style="background: #FEF2F2;">💸</div>
                <h3 class="text-lg font-extrabold text-slate-900 mb-2">Aplicativos tiram sua margem</h3>
                <p class="text-slate-500 text-sm leading-relaxed">
                    Você vende mais e lucra menos. A cada pedido, parte do valor vai para a plataforma — não para você.
                </p>
            </div>

            {{-- Card 2 --}}
            <div class="rounded-3xl bg-white p-8 shadow-sm ring-1 ring-slate-100 hover:shadow-md transition">
                <div class="h-12 w-12 rounded-2xl flex items-center justify-center text-2xl mb-5"
                     style="background: #FEF2F2;">👤</div>
                <h3 class="text-lg font-extrabold text-slate-900 mb-2">O cliente não é seu</h3>
                <p class="text-slate-500 text-sm leading-relaxed">
                    Quem controla recompra é a plataforma. Seu cliente se fideliza ao app, não à sua pizzaria.
                </p>
            </div>

            {{-- Card 3 --}}
            <div class="rounded-3xl bg-white p-8 shadow-sm ring-1 ring-slate-100 hover:shadow-md transition">
                <div class="h-12 w-12 rounded-2xl flex items-center justify-center text-2xl mb-5"
                     style="background: #FEF2F2;">⚠️</div>
                <h3 class="text-lg font-extrabold text-slate-900 mb-2">Dependência gera risco</h3>
                <p class="text-slate-500 text-sm leading-relaxed">
                    Mudança de taxa, banimento ou algoritmo pode afetar seu faturamento do dia para a noite.
                </p>
            </div>
        </div>

        <div class="mt-10 text-center">
            @if(Route::has('register'))
                <a href="{{ route('register') }}"
                   class="inline-flex items-center gap-2 rounded-xl px-6 py-3 text-sm font-extrabold text-white transition hover:opacity-90"
                   style="background: #DC2626;">
                    Quero vender direto
                </a>
            @endif
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     BENEFÍCIOS
═══════════════════════════════════════════ --}}
<section id="beneficios" class="py-20 sm:py-24 bg-white">
    <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-14">
            <span class="inline-block rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider mb-4"
                  style="background: #F0FDF4; color: #16A34A;">
                A solução
            </span>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight" style="color: #0F172A;">
                Seu próprio canal de vendas,<br class="hidden sm:block"> sem intermediários
            </h2>
            <p class="mt-4 text-lg text-slate-500 max-w-xl mx-auto">
                Tudo que você precisa para vender mais, gastar menos e ter controle total.
            </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach([
                ['💰', 'Mais lucro por pedido',       'Nossa taxa é muito menor que a dos grandes apps. Você fica com o que é seu.',        '#F0FDF4', '#16A34A'],
                ['🔁', 'Mais clientes recorrentes',   'Clientes salvam seu link e voltam a pedir direto. Sem disputar atenção no app.',  '#EFF6FF', '#2563EB'],
                ['📊', 'Mais controle da operação',   'Pedidos, cozinha e entrega em um fluxo único. Visão completa em tempo real.',     '#F8FAFC', '#475569'],
                ['⚡', 'Pagamento integrado',         'Pix e checkout sem complicação. Confirmação automática no painel.',               '#FFFBEB', '#D97706'],
                ['🚴', 'Entrega automatizada',        'Raio de entrega e taxas configuráveis por região. Você decide as regras.',        '#FFF1F2', '#DC2626'],
                ['🎛️', 'Gestão simples',              'Cadastre produtos, fotos e promoções em minutos. Sem precisar de TI.',           '#F5F3FF', '#7C3AED'],
            ] as [$icon, $title, $desc, $bg, $color])
                <div class="rounded-3xl p-7 ring-1 ring-slate-100 hover:shadow-md transition"
                     style="background: {{ $bg }};">
                    <div class="h-12 w-12 rounded-2xl flex items-center justify-center text-2xl mb-4 bg-white shadow-sm">
                        {{ $icon }}
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900 mb-2">{{ $title }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     COMPARATIVO
═══════════════════════════════════════════ --}}
<section id="comparativo" class="py-20 sm:py-24" style="background: #F8FAFC;">
    <div class="max-w-3xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-14">
            <span class="inline-block rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider text-slate-600 mb-4"
                  style="background: #E2E8F0;">
                Comparativo
            </span>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight" style="color: #0F172A;">
                Seu sistema vs aplicativos
            </h2>
        </div>

        <div class="rounded-3xl overflow-hidden shadow-sm ring-1 ring-slate-200">
            {{-- Cabeçalho --}}
            <div class="grid grid-cols-3 text-center text-xs sm:text-sm font-extrabold uppercase tracking-wider">
                <div class="py-4 px-4 text-left text-slate-500" style="background: #F1F5F9;">Critério</div>
                <div class="py-4 px-4 text-white" style="background: #0F172A;">Seu Sistema</div>
                <div class="py-4 px-4 text-slate-600" style="background: #E2E8F0;">Apps de Delivery</div>
            </div>

            @foreach([
                ['Comissão por pedido',     '✅ Taxa mínima', '❌ Até 30% por pedido'],
                ['Cliente é seu',           '✅ Sim',    '❌ Não'],
                ['Controle de preços',      '✅ Total',  '❌ Limitado'],
                ['Fidelização direta',      '✅ Sim',    '❌ Não'],
                ['Margem de lucro',         '🟢 Alta',   '🔴 Menor'],
                ['Dados dos clientes',      '✅ Seus',   '❌ Deles'],
            ] as $i => [$label, $good, $bad])
                <div class="grid grid-cols-3 text-center text-sm {{ $i % 2 === 0 ? 'bg-white' : '' }}"
                     style="{{ $i % 2 !== 0 ? 'background: #F8FAFC;' : '' }}">
                    <div class="py-4 px-4 text-left font-medium text-slate-700 border-r border-slate-100">{{ $label }}</div>
                    <div class="py-4 px-4 font-bold border-r border-slate-100" style="color: #16A34A;">{{ $good }}</div>
                    <div class="py-4 px-4 font-medium text-slate-500">{{ $bad }}</div>
                </div>
            @endforeach
        </div>

        <div class="mt-10 text-center">
            @if(Route::has('register'))
                <a href="{{ route('register') }}"
                   class="inline-flex items-center gap-2 rounded-2xl px-8 py-4 text-base font-extrabold text-white transition hover:opacity-90 hover:scale-105 shadow-xl"
                   style="background: #DC2626; box-shadow: 0 8px 24px rgba(220,38,38,0.3);">
                    Começar meu sistema próprio
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </a>
            @endif
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     COMO FUNCIONA
═══════════════════════════════════════════ --}}
<section id="como-funciona" class="py-20 sm:py-24 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-16">
            <span class="inline-block rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider text-red-600 mb-4"
                  style="background: #FEF2F2;">
                Simples assim
            </span>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight" style="color: #0F172A;">
                Comece em minutos
            </h2>
            <p class="mt-4 text-lg text-slate-500">
                Três passos para ter seu canal de pedidos funcionando.
            </p>
        </div>

        <div class="relative">
            {{-- Linha conectora --}}
            <div class="hidden sm:block absolute top-10 left-[calc(16.67%+1px)] right-[calc(16.67%+1px)] h-0.5 step-line z-0"></div>

            <div class="grid sm:grid-cols-3 gap-8 relative z-10">
                @foreach([
                    ['1', '🍕', 'Monte seu cardápio',         'Adicione produtos, fotos, tamanhos e promoções em poucos minutos. Sem precisar de programador.'],
                    ['2', '📱', 'Compartilhe no WhatsApp',    'Envie seu link direto no status, Instagram e grupos. Seus clientes pedem sem baixar app.'],
                    ['3', '💵', 'Receba os pedidos direto',   'Confirme e processe pagamentos pelo painel. Pix cai automaticamente na sua conta.'],
                ] as [$num, $icon, $title, $desc])
                    <div class="flex flex-col items-center text-center">
                        <div class="relative h-20 w-20 rounded-3xl flex items-center justify-center text-3xl shadow-lg ring-4 ring-white mb-5"
                             style="background: #0F172A;">
                            {{ $icon }}
                            <span class="absolute -top-2 -right-2 h-7 w-7 rounded-full flex items-center justify-center text-xs font-extrabold text-white ring-2 ring-white"
                                  style="background: #DC2626;">{{ $num }}</span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 mb-2">{{ $title }}</h3>
                        <p class="text-sm text-slate-500 leading-relaxed max-w-[220px]">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     NÚMEROS / PROVA
═══════════════════════════════════════════ --}}
<section class="py-20 sm:py-24" style="background: #F8FAFC;">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-12">
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: #0F172A;">
                Resultados reais para pizzarias independentes
            </h2>
        </div>

        <div class="grid sm:grid-cols-3 gap-6">
            <div class="rounded-3xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-100">
                <p class="text-5xl font-black mb-2" style="color: #DC2626;">+30%</p>
                <p class="text-base font-extrabold text-slate-800 mb-1">Mais margem por pedido</p>
                <p class="text-sm text-slate-500">Nossa taxa é muito menor que a dos grandes apps.</p>
            </div>
            <div class="rounded-3xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-100">
                <p class="text-6xl font-black mb-2" style="color: #16A34A;">3%</p>
                <p class="text-base font-extrabold text-slate-800 mb-1">Taxa muito abaixo do mercado</p>
                <p class="text-sm text-slate-500">Muito menor que os apps tradicionais. Você fica com a maior parte.</p>
            </div>
            <div class="rounded-3xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-100">
                <p class="text-5xl font-black mb-2" style="color: #2563EB;">🔁</p>
                <p class="text-base font-extrabold text-slate-800 mb-1">Clientes voltam direto</p>
                <p class="text-sm text-slate-500">Seu link é o atalho. Sem perder cliente para o algoritmo.</p>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     CALCULADORA DE PERDA
═══════════════════════════════════════════ --}}
<section class="py-20 sm:py-24 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <div class="rounded-3xl p-8 sm:p-10 ring-1 ring-slate-200" style="background: linear-gradient(135deg, #FFFFFF 0%, #F8FAFC 100%);">
            <div class="text-center">
                <span class="inline-block rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider text-red-600 mb-4"
                      style="background: #FEF2F2;">
                    Calculadora de perda
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight" style="color: #0F172A;">
                    Você vende R$ 30.000/mês?<br class="hidden sm:block"> Veja quanto pode estar perdendo em taxas
                </h2>
                <p class="mt-4 text-slate-600">
                    Comparativo simples entre <strong>app com 30%</strong> e <strong>sua operação com 3%</strong> por pedido.
                </p>
            </div>

            <div class="mt-8">
                <label for="faturamentoMensal" class="block text-sm font-bold text-slate-700 mb-2">Faturamento mensal estimado</label>
                <input id="faturamentoMensal" type="range" min="5000" max="100000" step="1000" value="30000" class="w-full accent-red-600">
                <div class="mt-2 flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>R$ 5.000</span>
                    <span id="faturamentoLabel" class="text-sm font-extrabold text-slate-900">R$ 30.000</span>
                    <span>R$ 100.000</span>
                </div>
            </div>

            <div class="mt-8 grid sm:grid-cols-3 gap-4">
                <div class="rounded-2xl p-5 ring-1 ring-slate-100 bg-white">
                    <p class="text-xs uppercase tracking-wider font-bold text-slate-500">Taxa no app (30%)</p>
                    <p id="taxaApp" class="mt-2 text-3xl font-black text-red-600">R$ 9.000</p>
                </div>
                <div class="rounded-2xl p-5 ring-1 ring-slate-100 bg-white">
                    <p class="text-xs uppercase tracking-wider font-bold text-slate-500">Sua taxa aqui (3%)</p>
                    <p id="taxaSistema" class="mt-2 text-3xl font-black text-green-600">R$ 900</p>
                </div>
                <div class="rounded-2xl p-5 ring-1 ring-red-100" style="background: #FEF2F2;">
                    <p class="text-xs uppercase tracking-wider font-bold text-red-700">Economia mensal estimada</p>
                    <p id="economiaMensal" class="mt-2 text-3xl font-black" style="color: #B91C1C;">R$ 8.100</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     CLOSE / CTA FINAL
═══════════════════════════════════════════ --}}
<section class="gradient-close py-20 sm:py-28 text-white text-center relative overflow-hidden">
    <div class="pointer-events-none absolute inset-0 opacity-5"
         style="background: radial-gradient(ellipse at center, #DC2626 0%, transparent 70%);"></div>

    <div class="relative max-w-3xl mx-auto px-4 sm:px-6">
        <h2 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-tight">
            Pare de pagar para vender.<br>
            <span style="color: #DC2626;">Venda direto.</span>
        </h2>
        <p class="mt-6 text-lg text-slate-300 max-w-xl mx-auto">
            Comece a vender direto para seus clientes hoje. Taxa mínima, sem mensalidade surpresa.
        </p>

        <div class="mt-10 flex flex-wrap justify-center gap-4">
            @if(Route::has('register'))
                <a href="{{ route('register') }}"
                   class="inline-flex items-center gap-2 rounded-2xl px-9 py-4 text-lg font-extrabold text-white shadow-2xl transition hover:opacity-90 hover:scale-105 active:scale-100"
                   style="background: #DC2626; box-shadow: 0 12px 32px rgba(220,38,38,0.45);">
                    Criar meu cardápio agora
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </a>
            @endif
            @if(Route::has('login'))
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-2 rounded-2xl border border-white/30 bg-white/10 px-9 py-4 text-lg font-bold text-white backdrop-blur transition hover:bg-white/20">
                    Já tenho conta
                </a>
            @endif
        </div>

        <div class="mt-8 flex flex-wrap justify-center gap-6 text-sm text-slate-400">
            <span class="flex items-center gap-1.5"><span class="text-green-400">✔</span> Sem mensalidade escondida</span>
            <span class="flex items-center gap-1.5"><span class="text-green-400">✔</span> Configuração em minutos</span>
            <span class="flex items-center gap-1.5"><span class="text-green-400">✔</span> Suporte incluído</span>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════
     FOOTER
═══════════════════════════════════════════ --}}
<footer class="py-8 border-t border-slate-200 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-slate-500">
        <span class="font-bold text-slate-800">🍕</span>
        <p>© {{ date('Y') }} — Todos os direitos reservados.</p>
        <div class="flex gap-4">
            @if(Route::has('login'))
                <a href="{{ route('login') }}" class="hover:text-red-600 transition">Entrar</a>
            @endif
            @if(Route::has('register'))
                <a href="{{ route('register') }}" class="hover:text-red-600 transition">Criar conta</a>
            @endif
        </div>
    </div>
</footer>

<script>
    (function () {
        const range = document.getElementById('faturamentoMensal');
        const faturamentoLabel = document.getElementById('faturamentoLabel');
        const taxaApp = document.getElementById('taxaApp');
        const taxaSistema = document.getElementById('taxaSistema');
        const economiaMensal = document.getElementById('economiaMensal');

        if (!range || !faturamentoLabel || !taxaApp || !taxaSistema || !economiaMensal) {
            return;
        }

        const formatBRL = (value) => new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL',
            maximumFractionDigits: 0,
        }).format(value);

        const update = () => {
            const faturamento = Number(range.value);
            const taxaMarketplace = faturamento * 0.30;
            const taxaDireta = faturamento * 0.03;
            const economia = taxaMarketplace - taxaDireta;

            faturamentoLabel.textContent = formatBRL(faturamento);
            taxaApp.textContent = formatBRL(taxaMarketplace);
            taxaSistema.textContent = formatBRL(taxaDireta);
            economiaMensal.textContent = formatBRL(economia);
        };

        range.addEventListener('input', update);
        update();
    })();
</script>

</body>
</html>
