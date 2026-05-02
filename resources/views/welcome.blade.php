<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Sistema de Cardápio Online para Delivery | Pedidos no WhatsApp com Pix Automático sem Taxas</title>

<meta
name="description"
content="Sistema de cardápio online para pizzaria, hamburgueria e delivery. Receba pedidos no WhatsApp com Pix automático, sem comissão de apps e com mais lucro por pedido."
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
height:6px;
background:#e2e8f0;
border-radius:10px;
outline:none;
}
input[type=range]::-webkit-slider-thumb{
-webkit-appearance:none;
width:18px;
height:18px;
background:#DC2626;
border-radius:50%;
cursor:pointer;
box-shadow:0 0 0 4px rgba(220,38,38,.15);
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

<nav class="hidden md:flex gap-8 text-sm font-semibold text-slate-600">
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
Começar a vender sem comissão
</a>
@endif

</div>
</div>
</header>


{{-- ================================================= --}}
{{-- HERO --}}
{{-- ================================================= --}}

<section class="bg-[linear-gradient(135deg,#0F172A_0%,#1E3A5F_60%,#102B48_100%)] relative overflow-hidden text-white">

<div class="max-w-4xl mx-auto px-4 sm:px-6 py-20 lg:py-28 text-center">

<div class="inline-flex mx-auto rounded-full bg-white/10 border border-white/20 px-4 py-2 text-xs font-bold uppercase tracking-wider text-blue-200 mb-6">
🍕 Sistema completo para pizzaria, hamburgueria, lanchonete e pastelaria
</div>

<h1 class="mx-auto max-w-3xl text-center text-balance text-3xl sm:text-4xl md:text-4xl lg:text-5xl font-extrabold leading-[1.1] tracking-tight">
Sistema de cardápio online para delivery
<span class="block mt-3 text-green-300 text-lg sm:text-xl lg:text-2xl font-semibold leading-tight">Pare de perder até 30% em cada pedido — dinheiro que deveria estar no seu caixa</span>
</h1>

<h2 class="sr-only">
Sistema de pedidos online para delivery com cardápio digital, WhatsApp e Pix automático
</h2>

<p class="mt-8 text-center text-base sm:text-xl text-slate-300 max-w-2xl mx-auto leading-relaxed">
Se você vende R$30.000/mês, dependendo da taxa,
pode estar deixando milhares de reais no aplicativo.
</p>

<p class="mt-6 text-green-400 font-bold">
Pedidos direto no WhatsApp — sem intermediário.
</p>

<p class="mt-7 text-red-400 font-bold">
Enquanto você lê isso, pedidos estão sendo taxados.
</p>

<div class="mt-12 flex flex-wrap justify-center gap-4">

@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="btn-primary shadow-2xl"
style="background:#DC2626;"
>
Começar a vender sem comissão
</a>
@endif

<a
href="#como-funciona"
class="btn-secondary"
>
Ver como funciona
</a>

</div>

<p class="text-sm text-slate-400 mt-5">
<span class="text-xs">leva menos de 5 minutos para começar a receber pedidos · grátis por 30 dias · sem cartão</span>
</p>

<p class="text-xs text-slate-300 mt-2 font-semibold">
Sem instalação. Sem app. Sem complicação.
</p>

<div class="mt-8 grid sm:grid-cols-3 gap-4 text-sm max-w-2xl mx-auto">

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-lg sm:text-2xl font-black text-green-400">Mais lucro por pedido</p>
<p class="mt-1 font-semibold">sem taxas abusivas</p>
</div>

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-lg sm:text-2xl font-black text-green-400">Pix automático</p>
<p class="mt-1 font-semibold">sem comprovante falso</p>
</div>

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-lg sm:text-2xl font-black text-green-400">Recupere pedidos perdidos</p>
<p class="mt-1 font-semibold">chame no WhatsApp</p>
</div>

</div>

<div class="mt-8 rounded-2xl bg-white/10 border border-white/20 p-4 max-w-xl mx-auto">
<p class="text-sm text-slate-300">
Use aplicativos para atrair clientes.<br>
Mas não para perder margem nas recompras.
</p>

<p class="text-sm text-green-300 font-semibold mt-3">
Você volta a controlar seus pedidos, seus clientes e sua margem.
</p>
</div>

</div>
</section>


{{-- ================================================= --}}
{{-- CALCULADORA --}}
{{-- ================================================= --}}

<section id="calculadora" class="py-24 bg-white">

<div class="max-w-3xl mx-auto px-4">

<div class="rounded-3xl p-4 sm:p-8 ring-1 ring-slate-200 bg-slate-50 fade-in">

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

<div class="mt-6 grid md:grid-cols-2 gap-4">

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

<div class="rounded-2xl bg-slate-900 text-white p-5">
<p class="text-xs uppercase font-bold text-slate-300">Resumo rápido</p>
<p class="mt-2 text-sm text-slate-300">Com taxa de <span id="taxaSelecionada" class="font-black text-white">23%</span>, a diferença vai direto para o seu caixa no canal próprio.</p>
</div>

</div>

<div class="mt-8">

<p class="text-sm text-red-600 font-bold text-center mb-3">
Arraste para ver quanto você perde por mês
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

<div class="mt-4 text-center">
<p id="faturamentoLabel" class="text-2xl sm:text-4xl font-black">
R$30.000
</p>
</div>

</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-8">

<div class="rounded-2xl bg-white p-4 sm:p-5">
<p class="text-xs font-bold text-slate-500 uppercase">
Taxas no app
</p>
<p id="taxaApp" class="mt-3 text-xl sm:text-3xl font-black text-red-600">
R$6.900
</p>
</div>

<div class="rounded-2xl bg-white p-4 sm:p-5">
<p class="text-xs font-bold text-slate-500 uppercase">
Custo no seu canal
</p>
<p id="taxaSistema" class="mt-3 text-xl sm:text-3xl font-black text-green-600">
R$900
</p>
</div>

<div class="rounded-2xl bg-red-50 p-4 sm:p-5">
<p class="text-xs font-bold text-red-700 uppercase">
Diferença por dia
</p>
<p id="perdaDia" class="mt-3 text-xl sm:text-3xl font-black text-red-700">
R$200
</p>
</div>

<div class="rounded-2xl bg-slate-900 p-4 sm:p-5 text-white">
<p class="text-xs font-bold uppercase">
Diferença por ano
</p>
<p id="economiaAnual" class="mt-3 text-xl sm:text-3xl font-black">
R$72.000
</p>
</div>

</div>

<div class="mt-5 rounded-2xl bg-red-50 border border-red-100 px-4 sm:px-5 py-3 text-center">
<p class="text-sm uppercase font-bold text-red-700">Diferença por mês</p>
<p id="perdaMensal" class="text-2xl sm:text-4xl font-black text-red-700 mt-1 pulse">R$6.000</p>
<p class="text-sm text-red-600 mt-2 font-semibold">Esse dinheiro paga aluguel, funcionários e estoque.
Mas hoje está indo direto para o aplicativo — todo mês.</p>
</div>

<p class="text-sm text-red-700 font-bold mt-2 text-center">
Isso já foi vendido. Não é previsão — é dinheiro real que você está entregando.
</p>

<p class="text-base text-slate-700 mt-4 font-semibold text-center">
Isso não é custo fixo.
É dinheiro que você já faturou — e está entregando.
</p>

@if(Route::has('register'))
<div class="mt-8 text-center">
<a
href="{{ route('register') }}"
class="btn-primary shadow-xl text-white"
style="background:#DC2626;"
>
Começar a vender sem comissão
</a>
<p class="mt-3 text-xs text-slate-500">leva menos de 5 minutos · sem cartão</p>
</div>
@endif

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

<section class="py-12 bg-slate-900 text-white">
<div class="max-w-4xl mx-auto px-4 text-center">

<p class="text-sm text-slate-400 uppercase font-bold mb-3">
Transparência total
</p>

<p class="text-2xl font-black">
Sistema pronto — você pode testar e ver funcionando na prática, sem promessa inflada
</p>

<p class="mt-4 text-slate-300 max-w-xl mx-auto">
Você não precisa confiar em depoimentos.
Pode testar, ver os números e decidir com base no seu próprio resultado.
</p>

</div>
</section>


{{-- ================================================= --}}
{{-- BENEFICIOS --}}
{{-- ================================================= --}}

<section id="beneficios" class="py-24 bg-slate-50">

<div class="max-w-6xl mx-auto px-4">

<div class="text-center mb-16">
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Um sistema completo de cardápio online para delivery
</h2>

<p class="mt-4 text-lg text-slate-500">
Não é só um link. É cardápio digital para delivery com gestão de verdade.
</p>

<p class="mt-3 text-sm font-semibold text-slate-700">
Sistema para delivery próprio com pedidos sem comissão.
</p>

<p class="mt-2 text-xs text-slate-400">
Ideal para delivery próprio, pedidos online e cardápio digital sem comissão
</p>
</div>

<div class="grid md:grid-cols-3 gap-7">

@foreach([
['📋','Cardápio completo','Variações de tamanho, adicionais e combos configuráveis'],
['💳','Receba sem erro no Pix','Confirmação automática — sem comprovante falso, sem dúvida'],
['🚚','Entrega por raio','Defina bairros, distâncias e taxas facilmente'],
['📊','Controle total da operação','Veja pedidos, produção e entregas acontecendo em tempo real'],
['🔥','Promoção do dia','Crie combos e ofertas com cálculo automático'],
['⚡','Pronto no mesmo dia','Cadastre e comece a receber pedidos hoje'],
] as [$i,$t,$d])

<div class="transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_20px_40px_rgba(0,0,0,.08)] bg-white rounded-3xl p-8 ring-1 ring-slate-100 shadow-sm fade-in">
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
{{-- SEGURANÇA PSICOLÓGICA --}}
{{-- ================================================= --}}

<section class="py-12 bg-white border-y border-slate-100">
<div class="max-w-4xl mx-auto px-4">
<div class="grid grid-cols-2 sm:grid-cols-4 gap-6 text-center">

<div>
<p class="text-2xl font-black text-green-600">30 dias grátis</p>
<p class="text-sm text-slate-500 mt-1">depois, só paga quando vender</p>
</div>

<div>
<p class="text-2xl font-black text-green-600">Sem fidelidade</p>
<p class="text-sm text-slate-500 mt-1">cancele quando quiser</p>
</div>

<div>
<p class="text-2xl font-black text-green-600">Pronto hoje</p>
<p class="text-sm text-slate-500 mt-1">configuração rápida</p>
</div>

<div>
<p class="text-2xl font-black text-green-600">Sem app</p>
<p class="text-sm text-slate-500 mt-1">seu cliente só usa o link</p>
</div>

</div>
</div>
</section>


{{-- ================================================= --}}
{{-- COMPARATIVO --}}
{{-- ================================================= --}}

<section id="comparativo" class="py-24 bg-slate-50">

<div class="max-w-5xl mx-auto px-4">

<div class="text-center mb-14">
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Aplicativos vs seu próprio canal
</h2>
</div>

<div class="grid md:grid-cols-2 gap-8 fade-in">

<div class="rounded-3xl p-8 bg-red-50">
<h3 class="text-2xl font-black mb-6">
Aplicativos
</h3>

<div class="space-y-4 font-semibold">
<p>❌ Comissão alta em cada pedido</p>
<p>❌ Cada pedido reduz sua margem</p>
<p>❌ Você não tem acesso ao seu cliente</p>
<p>❌ Disputa com concorrentes lado a lado</p>
<p>❌ Dependência do ranking</p>
<p>❌ Margem reduzida</p>
</div>

</div>

<div class="rounded-3xl p-8 bg-green-50">
<h3 class="text-2xl font-black mb-6">
Seu próprio sistema
</h3>

<div class="space-y-4 font-semibold">
<p>✅ Link próprio de pedidos (sem depender de aplicativos)</p>

<p>✅ Cada pedido aumenta seu lucro</p>

<p>✅ Vitrine sem concorrência </p>

<p>✅ Mais lucro por pedido (sem taxas abusivas)</p>

<p>✅ Pedido começa no WhatsApp e você controla o fechamento</p>

<p>✅ Pix automático com confirmação em tempo real</p>

<p>✅ Carrinho inteligente com controle de abandono</p>

<p>✅ Painel de produção em tempo real</p>

<p>✅ Controle total de cardápio, tamanhos e adicionais</p>

<p>✅ Canal próprio da sua marca</p>
</div>

</div>

</div>

<div class="mt-16 rounded-3xl bg-slate-900 text-white p-10 text-center">
<span class="text-xs uppercase font-black text-slate-400">Recuperação de vendas</span>

<h3 class="text-xl sm:text-2xl lg:text-3xl font-extrabold mt-3 text-balance">
Você está perdendo pedidos todos os dias — sem saber.
</h3>

<p class="mt-4 text-slate-300 max-w-2xl mx-auto">
Se o cliente não finaliza o pagamento, você vê isso em tempo real
e pode chamar no WhatsApp para fechar a venda.
</p>

<p class="mt-4 text-green-400 font-bold">
Esse pedido estava perdido. Agora virou dinheiro.
</p>

<div class="mt-8 grid md:grid-cols-3 gap-6 text-left">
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

<section class="py-24 bg-slate-50">
<div class="max-w-5xl mx-auto px-4">

<div class="rounded-[32px] bg-slate-900 text-white p-6 sm:p-12 text-center">

<span class="inline-block px-4 py-2 rounded-full bg-white/10 text-xs font-black uppercase mb-6">
Maior objeção resolvida
</span>

<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Pare de depender dos aplicativos para lucrar
</h2>

<p class="mt-6 text-sm sm:text-lg text-slate-300 max-w-2xl mx-auto">
Continue usando iFood e outros apps para atrair novos clientes. Mas transforme cada pedido em um cliente direto no seu WhatsApp — sem pagar comissão nas recompras.
</p>

<div class="mt-10 grid md:grid-cols-2 gap-6 text-left">

<div class="rounded-2xl bg-white/5 border border-white/10 p-6">
<p class="text-xs uppercase font-black text-slate-400 mb-3">Apps (aquisição)</p>
<p class="font-semibold text-slate-300">Descobre você → primeiro pedido → paga comissão.</p>
<p class="mt-2 text-slate-400 text-sm">Faz sentido. É custo de aquisição.</p>
</div>

<div class="rounded-2xl bg-green-500/10 border border-green-400/20 p-6">
<p class="text-xs uppercase font-black text-green-300 mb-3">Seu canal (retenção)</p>
<p class="font-semibold text-slate-200">Próximo pedido vai direto no seu WhatsApp → sem comissão.</p>
<p class="mt-2 text-green-400 text-sm">Aqui mora a margem.</p>
</div>

</div>

</div>

</div>
</section>


{{-- ================================================= --}}
{{-- COMO FUNCIONA --}}
{{-- ================================================= --}}

<section id="como-funciona" class="py-24 bg-white">

<div class="max-w-5xl mx-auto px-4">

<div class="text-center mb-16">
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Comece a receber pedidos para delivery hoje
</h2>
<p class="mt-4 text-slate-500 text-lg">3 passos simples. Sem complicação.</p>
</div>

<div class="relative">

<div class="hidden md:block absolute top-10 left-[18%] right-[18%] h-[2px] bg-[linear-gradient(90deg,#DC2626,rgba(220,38,38,.25))]"></div>

<div class="grid md:grid-cols-3 gap-10 relative z-10">

@foreach([
['1','🛠️','Cadastre seu cardápio em minutos','Produtos, tamanhos, adicionais e preços'],
['2','🔗','Envie o link no Instagram e WhatsApp','Compartilhe onde seu cliente já está'],
['3','📲','Receba pedidos organizados e pagos via Pix','Com controle de produção em tempo real']
] as [$n,$i,$t,$d])

<div class="text-center">
<div class="mx-auto h-20 w-20 rounded-3xl bg-slate-900 text-white flex items-center justify-center text-4xl relative mb-5">
{{ $i }}

<span class="absolute -top-2 -right-2 h-8 w-8 rounded-full bg-red-600 text-xs font-black flex items-center justify-center">
{{ $n }}
</span>

</div>

<h3 class="font-black text-xl">
{{ $t }}
</h3>

<p class="text-slate-500 mt-2 text-sm">{{ $d }}</p>

</div>

@endforeach

</div>

</div>

</div>
</section>


{{-- ================================================= --}}
{{-- AQUISIÇÃO + RETENÇÃO --}}
{{-- ================================================= --}}

<section class="py-24 bg-slate-50">

<div class="max-w-5xl mx-auto px-4">

<div class="grid md:grid-cols-2 gap-8 items-stretch">

<div class="rounded-3xl p-8 bg-white ring-1 ring-slate-100">
<p class="text-xs uppercase font-black text-slate-500 mb-4">Aquisição</p>
<h3 class="text-2xl font-black">Use marketplace para ser descoberto</h3>
<p class="mt-4 text-slate-600">Continue presente nos apps para alcance e primeira compra.</p>
</div>

<div class="rounded-3xl p-8 bg-slate-900 text-white">
<p class="text-xs uppercase font-black text-slate-300 mb-4">Retenção</p>
<h3 class="text-2xl font-black">Traga o cliente para seu canal próprio</h3>
<p class="mt-4 text-slate-300">Fidelize no WhatsApp com Pix integrado e proteja sua margem nas recompras.</p>
</div>

</div>

</div>
</section>


{{-- ================================================= --}}
{{-- FAQ --}}
{{-- ================================================= --}}

<section class="py-24 bg-white">

<div class="max-w-4xl mx-auto px-4">

<div class="text-center mb-14">
<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-balance">
Dúvidas comuns
</h2>
</div>

<div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">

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
{{-- SCORECARD DE POSICIONAMENTO --}}
{{-- ================================================= --}}

<section class="py-24 bg-slate-50">
<div class="max-w-4xl mx-auto px-4">

<div class="text-center mb-12">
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
'desc'  => 'Link direto do cardápio, compartilhável no WhatsApp e Instagram. O cliente abre, escolhe e paga — sem instalar nada, sem login obrigatório.',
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
<div class="mt-8 rounded-2xl bg-slate-900 text-white px-8 py-6 flex flex-col sm:flex-row items-start sm:items-center gap-5">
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


{{-- ================================================= --}}
{{-- CTA FINAL --}}
{{-- ================================================= --}}

<section class="bg-slate-900 py-12 text-center">
<div class="max-w-4xl mx-auto px-4">
<p class="text-xl font-black text-white">
Você já viu quanto está perdendo.
</p>

<p class="text-slate-400 mt-2">
Agora é só decidir se continua pagando ou começa a ficar com esse dinheiro.
</p>
</div>
</section>

<section class="bg-[linear-gradient(135deg,#0F172A_0%,#17263d_100%)] py-28 text-center text-white">

<div class="max-w-4xl mx-auto px-4">

<h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold leading-tight text-balance">
Cada pedido no aplicativo custa sua margem.<br>
<span style="color:#DC2626;">
Cada pedido no seu canal aumenta seu lucro.
</span>
</h2>

<p class="mt-8 text-base sm:text-lg text-slate-300">
Você não precisa de mais pedidos.
Precisa parar de perder dinheiro nos que já tem.
</p>

<p class="mt-4 text-red-400 font-bold">
Cada dia que passa, você continua pagando comissão.
</p>

<div class="mt-8 flex flex-wrap justify-center gap-4 text-sm text-slate-400">
<span>✔ 30 dias grátis — depois só paga quando vender</span>
<span>✔ Sem fidelidade</span>
<span>✔ Pix automático incluso</span>
</div>

@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="btn-primary mt-10 shadow-2xl"
style="background:#DC2626;"
>
Começar a vender sem comissão
</a>
<p class="mt-4 text-sm text-slate-400">30 dias grátis · sem cartão · cancele quando quiser</p>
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
const taxa = Number(elSelect?.value ?? 23) / 100;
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
