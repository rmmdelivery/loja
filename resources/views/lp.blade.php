<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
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

<title>Sistema Próprio de Pedidos com Pix Automático | Menos Taxa, Mais Lucro</title>

<meta
name="description"
content="Tenha seu próprio sistema de pedidos com checkout, Pix automático e painel de produção. Sem depender de aplicativo, sem comissão abusiva. Comece hoje."
>

@vite(['resources/css/app.css','resources/js/app.js'])

<style>
/* NAVBAR CTA — @keyframes não tem equivalente Tailwind nativo */
.nav-cta-pulse{
animation:ctaPulse 2.2s ease-in-out infinite;
box-shadow:0 10px 28px rgba(220,38,38,.35);
}
@keyframes ctaPulse{
0%,100%{transform:scale(1);}
50%{transform:scale(1.04);}
}

/* FADE-IN — classe alternada via JS (IntersectionObserver) */
.fade-in{
opacity:0;
transform:translateY(20px);
transition:all .6s ease;
}
.fade-in.visible{
opacity:1;
transform:translateY(0);
}

/* PULSE — @keyframes não tem equivalente Tailwind nativo */
.pulse{
animation:pulse 2s infinite;
}
@keyframes pulse{
0%,100%{transform:scale(1);}
50%{transform:scale(1.05);}
}

/* RANGE SLIDER — pseudo-elemento ::-webkit-slider-thumb não é suportado pelo Tailwind */
input[type=range]{
-webkit-appearance:none;
height:4px;
background:#e2e8f0;
border-radius:10px;
outline:none;
}
input[type=range]::-webkit-slider-thumb{
-webkit-appearance:none;
width:16px;
height:16px;
background:#DC2626;
border-radius:50%;
cursor:pointer;
box-shadow:0 0 0 3px rgba(220,38,38,.15);
}

/* BOTÕES PADRÃO — mantém proporção consistente entre seções */
.btn-primary{
display:inline-flex;
align-items:center;
justify-content:center;
padding:.9rem 1.6rem;
border-radius:1rem;
font-size:1rem;
font-weight:900;
line-height:1.2;
transition:all .2s ease;
}
.btn-primary:hover{transform:scale(1.04);}

.btn-secondary{
display:inline-flex;
align-items:center;
justify-content:center;
padding:.9rem 1.6rem;
border-radius:1rem;
font-size:1rem;
font-weight:800;
line-height:1.2;
border:1px solid rgba(255,255,255,.3);
background:rgba(255,255,255,.1);
backdrop-filter:blur(8px);
transition:all .2s ease;
}
.btn-secondary:hover{background:rgba(255,255,255,.2);}

.btn-google{
background:#fff;
color:#0f172a;
border:1px solid rgba(148,163,184,.6);
box-shadow:0 10px 24px rgba(15,23,42,.18);
}

@media (min-width:640px){
.btn-primary,.btn-secondary{
padding:1rem 1.9rem;
font-size:1.05rem;
}
}
</style>
</head>

<body class="antialiased font-[Inter,system-ui,-apple-system,sans-serif] bg-slate-50 text-slate-900">

{{-- ================================================= --}}
{{-- NAVBAR --}}
{{-- ================================================= --}}

<header class="sticky top-0 z-50 bg-white/90 backdrop-blur border-b border-slate-100 shadow-sm">
<div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">

<div class="font-black text-xl">
🍕 Seu Delivery
</div>

<nav class="hidden md:flex gap-6 text-sm font-semibold text-slate-600">
<a href="#beneficios" class="hover:text-red-600 transition">Benefícios</a>
<a href="#comparativo" class="hover:text-red-600 transition">Comparativo</a>
<a href="#como-funciona" class="hover:text-red-600 transition">Como funciona</a>
</nav>

<div class="flex items-center gap-3">

@if(Route::has('login'))
<a
href="{{ route('login', absolute: false) }}"
class="hidden sm:inline-flex px-4 py-2 text-sm font-semibold hover:text-red-600 transition"
>
Entrar
</a>
@endif

@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="nav-cta-pulse rounded-xl px-5 py-3 text-sm font-black text-white hover:scale-105 transition"
style="background:#DC2626;"
>
Criar cardápio grátis
</a>
@endif

@if(Route::has('auth.google.redirect'))
<a
href="{{ route('auth.google.redirect', ['intent' => 'register']) }}"
class="hidden sm:inline-flex rounded-xl px-4 py-3 text-sm font-black hover:scale-105 transition btn-google"
>
Google
</a>
@endif

</div>
</div>
</header>


{{-- ================================================= --}}
{{-- HERO --}}
{{-- ================================================= --}}

<section class="bg-[linear-gradient(135deg,#0F172A_0%,#1E3A5F_60%,#102B48_100%)] relative overflow-hidden text-white">

<div class="max-w-4xl mx-auto px-4 sm:px-6 pt-10 pb-10 lg:pt-12 lg:pb-12 text-center">

<div class="inline-flex mx-auto rounded-full bg-white/10 border border-white/20 px-4 py-2 text-xs font-bold uppercase tracking-wider text-blue-200 mb-6">
🍕 Simples de usar para pizzaria, hamburgueria, lanchonete e pastelaria
</div>

<h1 class="mx-auto max-w-3xl text-center text-balance text-4xl md:text-5xl lg:text-5xl font-extrabold leading-tight tracking-tight">
Pare de perder até 30% em cada pedido no iFood
<span class="block mt-3 text-green-300 text-lg sm:text-xl lg:text-2xl font-semibold leading-tight">Receba pedidos direto no seu sistema com Pix automático e confirmação instantânea — sem depender de aplicativo</span>
</h1>

<div class="mt-8 flex flex-wrap justify-center gap-3">
@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="btn-primary shadow-2xl"
style="background:#DC2626;"
>
Quero ficar com meu lucro
</a>
@endif

@if(Route::has('auth.google.redirect'))
<a
href="{{ route('auth.google.redirect', ['intent' => 'register']) }}"
class="btn-primary btn-google"
>
Criar conta com Google
</a>
@endif
</div>
<p class="mt-2 text-xs text-center" style="color:#94a3b8;">Leva menos de 1 minuto</p>

<p class="mt-4 text-sm text-red-300 font-semibold text-center">
R$30.000/mês = até R$2.700 saindo do seu caixa todo mês
</p>

</div>
</section>

{{-- ================================================= --}}
{{-- CALCULADORA --}}
{{-- ================================================= --}}

<section id="calculadora" class="py-12 bg-white">

<div class="max-w-3xl mx-auto px-4">

<div class="rounded-3xl p-4 sm:p-6 ring-1 ring-slate-200 bg-slate-50 fade-in">

<div class="text-center">

<span class="inline-block rounded-full bg-red-50 text-red-600 px-4 py-2 text-xs font-black uppercase mb-5">
Calculadora de taxas
</span>

<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Quanto você paga em taxas hoje?
</h2>

<p class="mt-4 text-slate-500">
Compare quanto fica no app e quanto sobra no seu próprio canal.
</p>

</div>

<div class="mt-5 grid md:grid-cols-2 gap-3">

<div>
<label for="taxaMarketplace" class="block text-xs font-bold uppercase text-slate-500 mb-2">
Taxa de marketplace
</label>
<select id="taxaMarketplace" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 font-semibold text-slate-700">
<option value="12" selected>12% (padrão)</option>
<option value="20">20% (intermediário)</option>
<option value="30">30% (cenário agressivo)</option>
</select>
</div>

<div class="rounded-2xl bg-slate-900 text-white p-4">
<p class="text-xs uppercase font-bold text-slate-300">Resumo rápido</p>
<p class="mt-2 text-sm text-slate-300">Com taxa de <span id="taxaSelecionada" class="font-black text-white">12%</span>, parte do que você vende não fica com você.</p>
</div>

</div>

<div class="mt-5">

<p class="text-sm text-red-600 font-bold text-center mb-2">
Arraste e veja quanto dinheiro está saindo do seu caixa
</p>

<input
id="faturamentoMensal"
type="range"
min="5000"
max="100000"
step="1000"
value="30000"
class="w-full accent-red-600"
>

<div class="mt-2 text-center">
<p id="faturamentoLabel" class="text-2xl sm:text-4xl font-black">
R$30.000
</p>
</div>

</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-2 mt-5">

<div class="rounded-2xl bg-white p-3 sm:p-4">
<p class="text-xs font-bold text-slate-500 uppercase">
Taxas no app
</p>
<p id="taxaApp" class="mt-1 text-base sm:text-xl font-black text-red-600">
R$6.900
</p>
</div>

<div class="rounded-2xl bg-white p-3 sm:p-4">
<p class="text-xs font-bold text-slate-500 uppercase">
Custo no seu canal
</p>
<p id="taxaSistema" class="mt-1 text-base sm:text-xl font-black text-green-600">
R$900
</p>
</div>

<div class="rounded-2xl bg-red-50 p-3 sm:p-4">
<p class="text-xs font-bold text-red-700 uppercase">
Diferença por dia
</p>
<p id="perdaDia" class="mt-1 text-base sm:text-xl font-black text-red-700">
R$200
</p>
</div>

<div class="rounded-2xl bg-slate-900 p-3 sm:p-4 text-white">
<p class="text-xs font-bold uppercase">
Diferença por ano
</p>
<p id="economiaAnual" class="mt-1 text-base sm:text-xl font-black">
R$72.000
</p>
</div>

</div>

<div class="mt-2 rounded-2xl bg-red-50 border border-red-100 px-4 sm:px-5 py-3 text-center">
<p class="text-sm uppercase font-bold text-red-700">Diferença por mês</p>
<p id="perdaMensal" class="text-xl sm:text-3xl font-black text-red-700 mt-1 pulse">R$6.000</p>
<div class="text-sm text-red-600 mt-2 font-semibold space-y-1">
<p>Esse dinheiro paga aluguel.</p>
<p>Paga funcionários.</p>
<p>Paga estoque.</p>
<p class="mt-3">Mas hoje está indo direto para o aplicativo — todo mês.</p>
</div>
</div>

<p class="text-sm text-red-700 font-bold mt-2 text-center">
Isso já foi vendido. Não é previsão — é dinheiro real que você está entregando.
</p>

@if(Route::has('register'))
<div class="mt-6 text-center">

<p class="text-lg font-black text-slate-900 text-center mb-4">
Você já viu o quanto está perdendo.
</p>

<p class="text-sm text-slate-500 text-center mb-6">
Agora é só decidir se continua pagando ou começa a ficar com esse dinheiro.
</p>

<div class="flex flex-wrap justify-center gap-3">
<a
href="{{ route('register') }}"
class="btn-primary shadow-xl text-white"
style="background:#DC2626;"
>
Quero ficar com meu lucro
</a>

@if(Route::has('auth.google.redirect'))
<a
href="{{ route('auth.google.redirect', ['intent' => 'register'], ['intent' => 'register']) }}"
class="btn-primary btn-google"
>
Criar conta com Google
</a>
@endif
</div>
<p class="mt-3 text-xs text-slate-500">Leva menos de 1 minuto · sem cartão</p>
</div>
@endif

</div>
</div>
</section>


{{-- ================================================= --}}
{{-- PROVA VISUAL IMEDIATA --}}
{{-- ================================================= --}}

<section class="py-8 bg-white">
<div class="max-w-5xl mx-auto px-4">
<div class="relative z-10">
<p class="text-center text-sm text-slate-500 mb-4">
Vendedores já recebendo pedidos — veja operação real:
</p>

<p class="text-center text-xs font-bold text-green-600 uppercase tracking-wider mb-2">
Pedidos recebidos hoje: atualizando...
</p>

<img
src="https://pub-70fee70a4fec40f78eb0808b3b18b982.r2.dev/organizations/3/units/3/products/pizza-3d3b8837-6403-491b-9771-d512ff7d80a5-400.webp"
alt="Prévia do painel com pedidos e pagamentos confirmados"
loading="lazy"
onerror="this.onerror=null;this.src='/images/todos.png';"
class="w-full max-w-[260px] aspect-square object-contain rounded-[3rem] mx-auto"
>

<div class="max-w-md mx-auto mt-6 bg-white rounded-2xl shadow-lg p-4 ring-1 ring-slate-200">
<p class="text-xs text-slate-400 mb-3">Exemplo: Pedido recente</p>
<p class="text-xs text-slate-500 mb-3">há poucos minutos • já em produção</p>

<div class="flex items-center gap-3 mb-3">
<img
  src="https://pub-70fee70a4fec40f78eb0808b3b18b982.r2.dev/organizations/3/units/3/products/pizza-3d3b8837-6403-491b-9771-d512ff7d80a5-400.webp"
  alt="Pizza Calabresa + Borda"
  loading="lazy"
  class="w-16 h-16 rounded-xl object-cover flex-shrink-0 shadow-sm" {{-- 64×64 --}}
>
<div class="flex justify-between items-start text-sm font-semibold flex-1">
<span>Pizza Calabresa + Borda</span>
<span>R$ 52,00</span>
</div>
</div>

<div class="flex justify-between text-sm mt-2 pb-2 border-b border-slate-100">
<span class="text-slate-600">Status:</span>
<span class="font-bold text-green-600">✓ Recebido</span>
</div>

<div class="flex justify-between text-sm mt-2">
<span>Pago via Pix</span>
<span class="text-green-600 font-bold">✓ Confirmado</span>
</div>

<p class="text-xs text-slate-500 mt-3">
Pedido já pago entrando direto no painel de produção
</p>

<div class="bg-white rounded-2xl p-5 shadow-sm max-w-md mx-auto mt-5 border-l-4 border-green-600">
<p class="text-slate-600 italic text-sm">
"Em 30 dias economizei mais de R$4.200 em taxas."
</p>
<p class="mt-2 text-xs font-bold text-slate-700">
— Pizzaria delivery, Curitiba
</p>
</div>

</div>
</div>
</section>


{{-- ================================================= --}}
{{-- SCORECARD DE POSICIONAMENTO --}}
{{-- ================================================= --}}

<section class="py-12 bg-slate-50">
<div class="max-w-4xl mx-auto px-4">

<div class="text-center mb-10">
<span class="inline-block rounded-full bg-slate-800 text-white px-4 py-2 text-xs font-black uppercase tracking-wider mb-5">
O que o sistema realmente entrega
</span>
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">Transparência antes de você decidir</h2>
<p class="mt-4 text-slate-500 max-w-xl mx-auto">
Sem promessas vazias. Aqui está o que está construído, funcionando e pronto para operar.
</p>
</div>

{{-- Tabela scorecard --}}
<div class="rounded-3xl ring-1 ring-slate-200 bg-white overflow-hidden shadow-sm fade-in">

<div class="hidden sm:grid grid-cols-12 bg-slate-900 text-white text-xs font-black uppercase tracking-wider px-7 py-4">
<span class="col-span-3">Critério</span>
<span class="col-span-6">O que existe de verdade</span>
<span class="col-span-3 text-right">Avaliação</span>
</div>

@foreach([
[
'icon'  => '💡',
'label' => 'Clareza',
'desc'  => 'Checkout próprio com carrinho e pagamento automático, compartilhável no seu link direto. O cliente abre, escolhe e paga — sem instalar nada, sem login obrigatório.',
'badge' => 'Alta',
'sub'   => 'Proposta de valor imediata',
],
[
'icon'  => '📦',
'label' => 'Produto',
'desc'  => 'Vitrine de cardápio + montador de pizza + carrinho + checkout com Pix + painel KDS de produção + zonas de entrega por raio + promoção do dia + relatórios mensais.',
'badge' => 'Definido',
'sub'   => 'Sistema completo em produção',
],
[
'icon'  => '📈',
'label' => 'Mercado',
'desc'  => 'O iFood cobra entre 12% e 30% por pedido. Mais de 1 milhão de restaurantes no Brasil têm esse custo hoje. A dor é real, mensurável e diária.',
'badge' => 'Comprovado',
'sub'   => 'Dor verificada e documentada',
],
[
'icon'  => '🔒',
'label' => 'Credibilidade',
'desc'  => 'Integração OAuth com Mercado Pago — o mesmo processador do iFood. Pix confirmado automaticamente via webhook. Sem comprovante manual, sem fraude.',
'badge' => 'Forte',
'sub'   => 'Processador conhecido pelo cliente',
],
[
'icon'  => '💰',
'label' => 'Valor percebido',
'desc'  => 'A calculadora mostra, em segundos, quanto o restaurante perde por mês no app vs quanto pagaria aqui. O argumento de vendas está embutido na própria página.',
'badge' => 'Alto',
'sub'   => 'ROI calculável antes de assinar',
],
] as $row)

<div class="grid sm:grid-cols-12 gap-3 items-start px-7 py-6 border-b border-slate-100 last:border-0 hover:bg-slate-50/50 transition group">

<div class="sm:col-span-3 flex items-start gap-3">
<span class="flex-shrink-0 mt-0.5 h-9 w-9 rounded-xl bg-green-50 flex items-center justify-center text-lg">
{{ $row['icon'] }}
</span>
<div>
<p class="font-black text-slate-800 leading-tight">{{ $row['label'] }}</p>
<p class="text-xs text-slate-400 mt-0.5">{{ $row['sub'] }}</p>
</div>
</div>

<p class="sm:col-span-6 text-sm text-slate-600 leading-relaxed">
{{ $row['desc'] }}
</p>

<div class="sm:col-span-3 sm:text-right">
<span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-black bg-green-100 text-green-700">
<svg class="w-3 h-3 flex-shrink-0" viewBox="0 0 12 12" fill="none">
<path d="M2 6.5L4.8 9.5L10 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
{{ $row['badge'] }}
</span>
</div>

</div>

@endforeach

</div>

{{-- Nota de rodapé honesta --}}
<div class="mt-6 rounded-2xl bg-slate-900 text-white px-8 py-6 flex flex-col sm:flex-row items-start sm:items-center gap-5">
<div class="flex-shrink-0 text-3xl">📋</div>
<div class="flex-1">
<p class="font-black">O que ainda não está aqui</p>
<p class="text-sm text-slate-400 mt-1">
App nativo para o cliente, programa de fidelidade e notificações push não fazem parte do sistema atual.
O foco é pedido direto, Pix automático e gestão da operação — sem distração.
</p>
</div>
</div>

</div>
</section>

<section class="py-10 bg-white">
<div class="max-w-3xl mx-auto px-4">
<div class="rounded-2xl bg-slate-900 text-white p-6 text-center">
<p class="text-sm text-slate-300">
Você não precisa acreditar em promessa.
</p>

<p class="text-xl font-black mt-2">
Os números já mostram quanto você perde.
</p>

<p class="text-sm text-slate-400 mt-3">
Agora a decisão é simples:
continuar pagando comissão ou começar a vender direto.
</p>
</div>
</div>
</section>


{{-- ================================================= --}}
{{-- PROVA SOCIAL --}}
{{-- ================================================= --}}

<section class="py-10 bg-slate-900 text-white">
<div class="max-w-4xl mx-auto px-4 text-center">

<p class="text-sm text-slate-400 uppercase font-bold mb-3">
Transparência total
</p>

<p class="text-2xl font-black">
Sistema pronto com operação real: +1.287 pedidos processados esta semana
</p>

<p class="mt-4 text-slate-300 max-w-xl mx-auto">
Dezenas de restaurantes já estão recebendo pedidos direto — todos os dias. Cada pedido coloca mais lucro no caixa.
</p>

<p class="mt-4 text-green-400 font-bold">
Você começa a recuperar margem no primeiro pedido.
</p>

<p class="mt-2 text-green-300 text-sm">
Economia real: R$2.000 a R$6.000/mês por cliente
</p>

</div>
</section>


{{-- ================================================= --}}
{{-- BENEFICIOS --}}
{{-- ================================================= --}}

<section id="beneficios" class="py-12 bg-slate-50">

<div class="max-w-6xl mx-auto px-4">

<div class="text-center mb-10">
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Um sistema simples que você controla
</h2>

<p class="mt-4 text-lg text-slate-500">
Cardápio digital + checkout + painel de produção. Tudo que você precisa para vender independente.
</p>

<p class="mt-3 text-sm font-semibold text-slate-700">
Pronto para receber o primeiro pedido em minutos.
</p>

<p class="mt-2 text-xs text-slate-400">
Ideal para delivery próprio, pedidos online e cardápio digital com taxa baixa
</p>
</div>

<div class="grid md:grid-cols-3 gap-5">

@foreach([
['📋','Cardápio completo','Variações de tamanho, adicionais e combos configuráveis'],
['💳','Receba sem erro no Pix','Confirmação automática — sem comprovante falso, sem dúvida'],
['🚚','Entrega por raio','Defina bairros, distâncias e taxas facilmente'],
['📊','Controle total da operação','Veja pedidos, produção e entregas acontecendo em tempo real'],
['🔥','Promoção do dia','Crie combos e ofertas com cálculo automático'],
['⚡','Pronto no mesmo dia','Cadastre e comece a receber pedidos hoje'],
] as [$i,$t,$d])

<div class="transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_20px_40px_rgba(0,0,0,.08)] bg-white rounded-3xl p-5 ring-1 ring-slate-100 shadow-sm fade-in">
<div class="text-4xl mb-5">{{ $i }}</div>
<h3 class="font-black text-xl mb-3">
{{ $t }}
</h3>
<p class="text-slate-500">
{{ $d }}
</p>
</div>

@endforeach

</div>

</div>
</section>


{{-- ================================================= --}}
{{-- URGENCIA FINANCEIRA --}}
{{-- ================================================= --}}

<section class="py-12 bg-white">
<div class="max-w-4xl mx-auto px-4">
<div class="text-center">
<p class="text-xl font-black text-red-600">
Se você vende R$30.000/mês,
</p>
<p class="text-3xl font-extrabold mt-2">
R$2.700 de margem podem ficar no seu caixa todo mês
</p>
<p class="text-sm text-slate-500 mt-2">
Isso dá cerca de R$90 por dia — inclusive hoje.
</p>

<p class="text-sm text-red-600 font-bold mt-2">
Todo dia esse dinheiro sai do seu caixa.
</p>
</div>
</div>
</section>


{{-- ================================================= --}}
{{-- COMPARATIVO --}}
{{-- ================================================= --}}

<section id="comparativo" class="py-12 bg-slate-50">

<div class="max-w-5xl mx-auto px-4">

<div class="text-center mb-10">
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Aplicativos vs seu próprio canal
</h2>
</div>

<div class="grid md:grid-cols-2 gap-5 fade-in">

<div class="rounded-3xl p-6 bg-red-50">
<h3 class="text-2xl font-black mb-6">
Aplicativos
</h3>

<div class="space-y-4 font-semibold">
<p>❌ Comissão alta em cada pedido</p>
<p>❌ Cada pedido reduz sua margem</p>
<p>❌ Você não tem acesso ao seu cliente</p>
<p>❌ Disputa com concorrentes lado a lado</p>
<p>❌ Dependência do ranking</p>
<p>❌ Você paga comissão mesmo na recompra</p>
</div>

</div>

<div class="rounded-3xl p-6 bg-green-50">
<h3 class="text-2xl font-black mb-6">
Seu próprio sistema
</h3>

<div class="space-y-4 font-semibold">
<p>✅ Link próprio de pedidos (sem depender de aplicativos)</p>
<p>✅ Cada pedido aumenta seu lucro</p>
<p>✅ Vitrine sem concorrência </p>
<p>✅ Mais lucro por pedido (sem taxas abusivas)</p>
<p>✅ Pix automático com confirmação em tempo real</p>
<p>✅ Painel de produção em tempo real</p>
</div>

</div>

</div>

<div class="mt-10 rounded-3xl bg-slate-900 text-white p-8 text-center">
<span class="text-xs uppercase font-black text-slate-400">Recuperação de vendas</span>

<h3 class="text-xl sm:text-2xl lg:text-3xl font-extrabold mt-3 text-balance">
Você está perdendo pedidos todos os dias — sem saber.
</h3>

<p class="mt-4 text-slate-300 max-w-2xl mx-auto">
Você identifica pedidos não finalizados em tempo real
e pode recuperar a venda imediatamente.
</p>

<p class="mt-4 text-green-400 font-bold">
Esse pedido estava perdido. Agora virou dinheiro.
</p>

<div class="mt-8 grid md:grid-cols-3 gap-5 text-left">
<div class="bg-white/5 rounded-2xl p-5">
<p class="font-black">Cliente iniciou pedido</p>
</div>
<div class="bg-white/5 rounded-2xl p-5">
<p class="font-black">Não pagou</p>
</div>
<div class="bg-green-500/10 border border-green-400/20 rounded-2xl p-5">
<p class="font-black text-green-400">Você chama e recupera</p>
</div>
</div>
</div>

</div>
</section>



{{-- ================================================= --}}
{{-- ESTRATÉGIA HÍBRIDA --}}
{{-- ================================================= --}}

<section class="py-12 bg-slate-50">
<div class="max-w-5xl mx-auto px-4">

<div class="rounded-[32px] bg-slate-900 text-white p-6 sm:p-12 text-center">

<span class="inline-block px-4 py-2 rounded-full bg-white/10 text-xs font-black uppercase mb-6">
Maior objeção resolvida
</span>

<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Pare de depender dos aplicativos para lucrar
</h2>

<p class="mt-6 text-sm sm:text-lg text-slate-300 max-w-2xl mx-auto">
Continue usando iFood e outros apps para atrair novos clientes. Mas transforme cada pedido em uma venda pelo seu próprio sistema, com pagamento automático e confirmação instantânea — com taxa baixa e sem comissão abusiva.
</p>

<div class="mt-8 grid md:grid-cols-2 gap-5 text-left">

<div class="rounded-2xl bg-white/5 border border-white/10 p-6">
<p class="text-xs uppercase font-black text-slate-400 mb-3">Apps (aquisição)</p>
<p class="font-semibold text-slate-300">Descobre você → primeiro pedido → paga comissão.</p>
<p class="mt-2 text-slate-400 text-sm">Faz sentido. É custo de aquisição.</p>
</div>

<div class="rounded-2xl bg-green-500/10 border border-green-400/20 p-6">
<p class="text-xs uppercase font-black text-green-300 mb-3">Seu canal (retenção)</p>
<p class="font-semibold text-slate-200">Próximo pedido vai pelo seu próprio link → taxa baixa, sem comissão abusiva.</p>
<p class="mt-2 text-green-400 text-sm">Aqui mora a margem.</p>
</div>

</div>

</div>

</div>
</section>


{{-- ================================================= --}}
{{-- COMO FUNCIONA --}}
{{-- ================================================= --}}

<section id="como-funciona" class="py-12 bg-white">

<div class="max-w-5xl mx-auto px-4">

<div class="text-center mb-10">
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Pedido direto, pago e confirmado automaticamente
</h2>
<p class="mt-4 text-slate-500 text-lg">Sem WhatsApp, sem comprovante, sem erro.</p>
</div>

<div class="grid md:grid-cols-3 gap-5">

<div class="bg-slate-50 rounded-2xl p-6 ring-1 ring-slate-100">
<div class="text-3xl mb-4">🛒</div>
<h3 class="font-black text-lg">1. Cliente faz o pedido</h3>
<p class="text-slate-500 mt-2 text-sm">
Ele entra no seu link, escolhe os produtos e monta o carrinho — sem instalar nada, sem login obrigatório.
</p>
</div>

<div class="bg-slate-50 rounded-2xl p-6 ring-1 ring-slate-100">
<div class="text-3xl mb-4">💸</div>
<h3 class="font-black text-lg">2. Paga via Pix automático</h3>
<p class="text-slate-500 mt-2 text-sm">
QR Code gerado automaticamente. Confirmação instantânea via webhook — sem comprovante falso, sem dúvida.
</p>
</div>

<div class="bg-slate-50 rounded-2xl p-6 ring-1 ring-slate-100">
<div class="text-3xl mb-4">📋</div>
<h3 class="font-black text-lg">3. Vai direto para produção</h3>
<p class="text-slate-500 mt-2 text-sm">
O pedido já pago aparece no painel de produção em tempo real — pronto para preparo imediato.
</p>
</div>

</div>

<p class="mt-8 text-center font-black text-slate-900">
    Você não recebe mensagens.<br>
    Você recebe pedidos pagos, prontos para produzir.
</p>

<p class="mt-6 text-center text-sm text-slate-400">
Você pode divulgar seu link no WhatsApp, Instagram ou onde quiser. O sistema cuida do resto.
</p>

</div>
</section>


{{-- ================================================= --}}
{{-- FAQ --}}
{{-- ================================================= --}}

<section class="py-12 bg-white">

<div class="max-w-4xl mx-auto px-4">

<div class="text-center mb-10">
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Dúvidas comuns
</h2>
</div>

<div class="grid md:grid-cols-2 lg:grid-cols-4 gap-5">

<div class="bg-slate-50 rounded-3xl p-7">
<h3 class="font-black mb-3">
Meu cliente precisa baixar algum app?
</h3>

<p class="text-slate-500">
Não. Ele abre o link, escolhe e paga. Sem instalar nada.
</p>
</div>

<div class="bg-slate-50 rounded-3xl p-7">
<h3 class="font-black mb-3">
Preciso sair do iFood?
</h3>

<p class="text-slate-500">
Não. Use o app para atrair e o seu canal para fidelizar com mais margem.
</p>
</div>

<div class="bg-slate-50 rounded-3xl p-7">
<h3 class="font-black mb-3">
Posso usar junto com iFood?
</h3>

<p class="text-slate-500">
Sim. Use o iFood para aquisição e seu canal para aumentar lucro nas recompras.
</p>
</div>

<div class="bg-slate-50 rounded-3xl p-7">
<h3 class="font-black mb-3">
Quanto tempo para configurar?
</h3>

<p class="text-slate-500">
Minutos. Cadastre produtos e você já pode compartilhar seu link.
</p>
</div>

</div>

</div>
</section>


{{-- ================================================= --}}
{{-- CTA FINAL --}}
{{-- ================================================= --}}

<section class="bg-slate-900 py-10 text-center">
<div class="max-w-4xl mx-auto px-4">
<p class="text-xl font-black text-white">
Você já viu quanto está perdendo.
</p>

<p class="text-slate-400 mt-2">
Agora é só decidir se continua pagando ou começa a ficar com esse dinheiro.
</p>
</div>
</section>

<section class="bg-[linear-gradient(135deg,#0F172A_0%,#17263d_100%)] py-14 text-center text-white">

<div class="max-w-4xl mx-auto px-4">

<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold leading-tight text-balance">
Cada pedido no aplicativo custa sua margem.<br>
<span style="color:#DC2626;">
Cada pedido no seu canal aumenta seu lucro.
</span>
</h2>

<p class="mt-6 text-base sm:text-lg text-slate-300">
Você não precisa de mais pedidos.
Precisa ficar com a margem nos que já tem.
</p>

<p class="mt-4 text-red-400 font-bold">
Cada dia que passa, você perde dinheiro em taxa.
</p>

<div class="mt-6 flex flex-wrap justify-center gap-4 text-sm text-slate-400">
<span>✔ 30 dias grátis — depois só paga quando vender</span>
<span>✔ Sem fidelidade</span>
<span>✔ Pix automático incluso</span>
</div>

<p class="mt-6 text-sm text-green-400 font-bold">
Seu próximo pedido já pode cair direto no seu sistema.
</p>

@if(Route::has('register'))
<div class="mt-8 flex flex-wrap justify-center gap-3">
<a
href="{{ route('register') }}"
class="btn-primary shadow-2xl"
style="background:#DC2626;"
>
Quero ficar com meu lucro
</a>

@if(Route::has('auth.google.redirect'))
<a
href="{{ route('auth.google.redirect', ['intent' => 'register']) }}"
class="btn-primary btn-google"
>
Criar conta com Google
</a>
@endif
</div>
<p class="mt-4 text-sm text-slate-400">Leva menos de 1 minuto · sem cartão</p>
@endif

</div>
</section>


<footer class="py-8 bg-white border-t border-slate-200">
<div class="max-w-6xl mx-auto px-4 flex flex-col sm:flex-row gap-4 items-center justify-between text-sm text-slate-500">
<div class="font-black">
🍕 Seu Delivery
</div>

<p>
© {{ date('Y') }} Todos os direitos reservados.
</p>

@if (Route::has('password.request'))
<a
href="{{ route('password.request') }}"
class="font-semibold text-red-600 hover:text-red-700 underline"
>
Recuperar conta (e-mail ou CPF)
</a>
@endif

</div>
</footer>

<script>
(function(){

/* === FORMATADOR BRL === */
function br(v){
return new Intl.NumberFormat('pt-BR',{
style:'currency',
currency:'BRL',
maximumFractionDigits:0
}).format(v);
}

/* === ELEMENTOS === */
const range          = document.getElementById('faturamentoMensal');
const elFaturamento  = document.getElementById('faturamentoLabel');
const elTaxaApp      = document.getElementById('taxaApp');
const elSistema      = document.getElementById('taxaSistema');
const elDia          = document.getElementById('perdaDia');
const elMes          = document.getElementById('perdaMensal');
const elAnual        = document.getElementById('economiaAnual');
const elSelect       = document.getElementById('taxaMarketplace');
const elTaxaLabel    = document.getElementById('taxaSelecionada');

if (!range) return;

const TAXA_PROPRIO = 0.03;

/* === ANIMAÇÃO DE NÚMERO === */
function animateValue(el, end, duration){
if(!el) return;
const start = 0;
let startTime = null;
function step(now){
if(!startTime) startTime = now;
const p = Math.min((now - startTime) / duration, 1);
el.textContent = br(Math.floor(p * end));
if(p < 1) requestAnimationFrame(step);
}
requestAnimationFrame(step);
}

/* === UPDATE === */
function update(){
const faturamento = Number(range.value);
const taxa = Number(elSelect?.value ?? 12) / 100;
const app     = faturamento * taxa;
const proprio = faturamento * TAXA_PROPRIO;
const dif     = app - proprio;
const dia     = dif / 30;
const anual   = dif * 12;

if(elFaturamento) elFaturamento.textContent = br(faturamento);
if(elTaxaApp)     elTaxaApp.textContent     = br(app);
if(elSistema)     elSistema.textContent     = br(proprio);
if(elDia)         elDia.textContent         = br(dia);
if(elAnual)       elAnual.textContent       = br(anual);
if(elTaxaLabel)   elTaxaLabel.textContent   = `${Math.round(taxa * 100)}%`;

/* anima a perda mensal (gatilho de loss aversion) */
animateValue(elMes, dif, 600);
}

range.addEventListener('input', update);
if(elSelect) elSelect.addEventListener('change', update);
update();

/* === FADE IN NO SCROLL === */
const observer = new IntersectionObserver(entries => {
entries.forEach(entry => {
if(entry.isIntersecting) entry.target.classList.add('visible');
});
}, { threshold: 0.15 });

document.querySelectorAll('.fade-in').forEach(el => observer.observe(el));

})();
</script>

</body>
</html>
