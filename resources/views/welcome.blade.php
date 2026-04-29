<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Venda direto no WhatsApp e pare de pagar comissões</title>

<meta
name="description"
content="Crie seu próprio canal de pedidos, venda pelo WhatsApp, receba com Pix e reduza taxas dos aplicativos."
>

@vite(['resources/css/app.css','resources/js/app.js'])

<style>
:root{
--dark:#0F172A;
--red:#DC2626;
--green:#16A34A;
--base:#F8FAFC;
}

body{
font-family:Inter,system-ui,-apple-system,sans-serif;
background:#F8FAFC;
color:#0F172A;
}

.hero-gradient{
background:
linear-gradient(
135deg,
#0F172A 0%,
#1E3A5F 60%,
#102B48 100%
);
}

.close-gradient{
background:
linear-gradient(
135deg,
#0F172A 0%,
#17263d 100%
);
}

.float-a{
animation:f1 4s ease infinite;
}

.float-b{
animation:f1 4s ease infinite 1.2s;
}

.float-c{
animation:f1 4s ease infinite 2s;
}

.nav-cta-pulse{
animation:ctaPulse 2.2s ease-in-out infinite;
box-shadow:0 10px 28px rgba(220,38,38,.35);
}

@keyframes ctaPulse{
0%,100%{
transform:scale(1);
}
50%{
transform:scale(1.04);
}
}

@keyframes f1{
0%,100%{
transform:translateY(0px);
}
50%{
transform:translateY(-8px);
}
}

.step-line{
background:
linear-gradient(
90deg,
#DC2626,
rgba(220,38,38,.25)
);
}
</style>
</head>

<body class="antialiased">

{{-- ================================================= --}}
{{-- NAVBAR --}}
{{-- ================================================= --}}

@auth
@include('layouts.navigation')
@else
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
href="{{ route('login') }}"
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
Começar agora
</a>
@endif

</div>
</div>
</header>
@endauth


{{-- ================================================= --}}
{{-- HERO --}}
{{-- ================================================= --}}

<section class="hero-gradient relative overflow-hidden text-white">

<div class="absolute -top-20 -right-24 h-[500px] w-[500px] rounded-full opacity-10"
style="background:radial-gradient(circle,#DC2626,transparent 70%);"></div>

<div class="max-w-6xl mx-auto px-4 sm:px-6 py-20 lg:py-28">

<div class="grid lg:grid-cols-2 gap-16 items-center">


<div>

<div class="inline-flex rounded-full bg-white/10 border border-white/20 px-4 py-2 text-xs font-bold uppercase tracking-wider text-blue-200 mb-6">
🚀 Seu canal próprio para vender mais
</div>


<h1 class="text-5xl lg:text-6xl font-extrabold leading-[1.05] tracking-tight">
Transforme pedidos em lucro,<br>
não em comissão<br>
para aplicativos
</h1>

<p class="mt-6 text-xl text-slate-300 max-w-xl leading-relaxed">
Transforme pedidos em lucro próprio com Pix integrado e recompra recorrente. Enquanto isso, os apps continuam captando cliente para você.
</p>


<div class="mt-8 flex flex-wrap gap-4">

@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="rounded-2xl px-8 py-5 text-lg font-black shadow-2xl hover:scale-105 transition"
style="background:#DC2626;"
>
Recuperar minha margem agora
</a>
@endif

<a
href="#calculadora"
class="rounded-2xl border border-white/30 bg-white/10 px-8 py-5 font-bold backdrop-blur hover:bg-white/20 transition"
>
Calcular perdas
</a>

</div>


<div class="mt-8 grid sm:grid-cols-3 gap-4 text-sm">

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-2xl font-black text-green-400">Até 23%</p>
<p class="mt-1 font-semibold">margem preservada</p>
</div>

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-2xl font-black text-green-400">minutos</p>
<p class="mt-1 font-semibold">pedidos no WhatsApp</p>
</div>

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-2xl font-black text-green-400">100%</p>
<p class="mt-1 font-semibold">Pix + entrega automatizada</p>
</div>

</div>

</div>


<div class="mt-8 rounded-2xl bg-white/10 border border-white/20 p-4">
<div class="grid sm:grid-cols-3 gap-4 text-xs sm:text-sm font-semibold text-slate-200">
<div>
<p class="text-green-300 text-lg font-black">+120 mil</p>
<p>pedidos processados na plataforma</p>
</div>
<div>
<p class="text-green-300 text-lg font-black">R$ 8,4 mi</p>
<p>em vendas recorrentes no canal próprio</p>
</div>
<div>
<p class="text-green-300 text-lg font-black">4.8/5</p>
<p>satisfação média de operação</p>
</div>
</div>
</div>



<div class="relative flex justify-center lg:justify-end">

<div class="relative w-[320px]">

<div class="rounded-[30px] overflow-hidden shadow-2xl ring-1 ring-white/20 bg-slate-800">

<div class="px-5 py-3 border-b border-white/10 flex justify-between">
<div class="flex gap-2">
<div class="h-2.5 w-2.5 rounded-full bg-red-500"></div>
<div class="h-2.5 w-2.5 rounded-full bg-yellow-400"></div>
<div class="h-2.5 w-2.5 rounded-full bg-green-500"></div>
</div>

<span class="text-[10px] text-slate-400">
pizzaria.link
</span>
</div>

<div class="p-4 space-y-4">

<div class="rounded-2xl p-4 bg-red-600">
<p class="text-xs font-bold">
🔥 Promoção do dia
</p>

<p class="text-2xl font-black mt-1">
Calabresa + Coca
</p>

<p class="mt-2 text-xl font-black">
R$ 59,90
</p>
</div>


<div class="grid grid-cols-2 gap-3">

<div class="bg-white/10 rounded-xl p-3">
<p class="font-bold text-sm">
Margherita
</p>
<p class="text-green-400 text-sm font-black">
R$42
</p>
</div>

<div class="bg-white/10 rounded-xl p-3">
<p class="font-bold text-sm">
Frango
</p>
<p class="text-green-400 text-sm font-black">
R$44
</p>
</div>

</div>

<div class="rounded-xl bg-green-600 p-4">
<p class="font-bold">
🛒 Pedido confirmado
</p>
<p class="text-green-100 text-sm">
Pix recebido automaticamente
</p>
</div>

</div>
</div>


<div class="float-a hidden md:block absolute -left-44 top-6 bg-white rounded-2xl shadow-xl px-4 py-3 whitespace-nowrap">
<p class="text-xs font-black text-green-600">
12 pedidos agora
</p>
</div>

<div class="float-b hidden md:block absolute -left-48 top-1/2 -translate-y-1/2 bg-white rounded-2xl shadow-xl px-4 py-3 whitespace-nowrap">
<p class="text-xs font-black text-green-600">
Pix recebido
</p>
</div>

<div class="float-c hidden md:block absolute -left-44 bottom-4 bg-white rounded-2xl shadow-xl px-4 py-3 whitespace-nowrap">
<p class="text-xs font-black text-green-600">
+R$1.247 hoje
</p>
</div>

</div>

</div>


</div>
</div>
</section>



{{-- ================================================= --}}
{{-- CALCULADORA --}}
{{-- ================================================= --}}

<section id="calculadora" class="py-24 bg-white">

<div class="max-w-4xl mx-auto px-4">

<div class="rounded-3xl p-10 ring-1 ring-slate-200 bg-slate-50">

<div class="text-center">

<span class="inline-block rounded-full bg-red-50 text-red-600 px-4 py-2 text-xs font-black uppercase mb-5">
Calculadora de perdas
</span>

<h2 class="text-4xl font-extrabold">
Quanto os apps estão tirando do seu caixa?
</h2>

<p class="mt-4 text-slate-500">
Veja quanto pode estar indo embora todos os meses.
</p>

</div>


<div class="mt-8 grid md:grid-cols-2 gap-4">

<div>
<label for="taxaMarketplace" class="block text-xs font-bold uppercase text-slate-500 mb-2">
Taxa de marketplace
</label>
<select id="taxaMarketplace" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 font-semibold text-slate-700">
<option value="23" selected>23% (padrão)</option>
<option value="15">15% (cenário otimista)</option>
<option value="30">30% (cenário agressivo)</option>
</select>
</div>

<div class="rounded-2xl bg-slate-900 text-white p-5">
<p class="text-xs uppercase font-bold text-slate-300">Resumo rápido</p>
<p class="mt-2 text-sm text-slate-300">Com taxa de <span id="taxaSelecionada" class="font-black text-white">23%</span>, sua perda vira oportunidade de lucro no seu canal.</p>
</div>

</div>


<div class="mt-10">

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
<p id="faturamentoLabel" class="text-4xl font-black">
R$30.000
</p>
</div>

</div>


<div class="grid md:grid-cols-4 gap-4 mt-10">

<div class="rounded-2xl bg-white p-6">
<p class="text-xs font-bold text-slate-500 uppercase">
No app
</p>
<p id="taxaApp" class="mt-3 text-3xl font-black text-red-600">
R$6.900
</p>
</div>

<div class="rounded-2xl bg-white p-6">
<p class="text-xs font-bold text-slate-500 uppercase">
Canal próprio
</p>
<p id="taxaSistema" class="mt-3 text-3xl font-black text-green-600">
R$900
</p>
</div>

<div class="rounded-2xl bg-red-50 p-6">
<p class="text-xs font-bold text-red-700 uppercase">
Você perde por dia
</p>
<p id="perdaDia" class="mt-3 text-3xl font-black text-red-700">
R$200
</p>
</div>

<div class="rounded-2xl bg-slate-900 p-6 text-white">
<p class="text-xs font-bold uppercase">
Você perde por ano
</p>
<p id="economiaAnual" class="mt-3 text-3xl font-black">
R$72.000
</p>
</div>

</div>

<div class="mt-6 rounded-2xl bg-red-50 border border-red-100 px-6 py-4 text-center">
<p class="text-sm uppercase font-bold text-red-700">Você perde por mês</p>
<p id="perdaMensal" class="text-4xl font-black text-red-700 mt-1">R$6.000</p>
</div>

@if(Route::has('register'))
<div class="mt-8 text-center">
<a
href="{{ route('register') }}"
class="inline-flex rounded-2xl px-8 py-4 text-base font-black text-white shadow-xl hover:scale-105 transition"
style="background:#DC2626;"
>
Recuperar minha margem agora
</a>
</div>
@endif

</div>
</div>
</section>



{{-- ================================================= --}}
{{-- BENEFICIOS --}}
{{-- ================================================= --}}

<section id="beneficios" class="py-24 bg-slate-50">

<div class="max-w-6xl mx-auto px-4">

<div class="text-center mb-16">
<h2 class="text-4xl font-extrabold">
Seu canal próprio gera lucro recorrente
</h2>

<p class="mt-4 text-lg text-slate-500">
Mais margem, recompra e independência.
</p>
</div>


<div class="grid md:grid-cols-3 gap-7">

@foreach([
['💰','Mais lucro','Proteja sua margem em cada pedido'],
['🔁','Clientes recorrentes','Seu link vira canal próprio de recompra'],
['📱','Pedidos pelo WhatsApp','Venda onde seu cliente já está'],
['⚡','Pix integrado','Receba automaticamente'],
['🚴','Entrega automatizada','Raio e taxas configuráveis'],
['🎛️','Gestão simples','Cadastre e opere sem complicação'],
] as [$i,$t,$d])

<div class="bg-white rounded-3xl p-8 ring-1 ring-slate-100 shadow-sm">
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
{{-- COMPARATIVO --}}
{{-- ================================================= --}}

<section id="comparativo" class="py-24 bg-white">

<div class="max-w-5xl mx-auto px-4">

<div class="text-center mb-14">
<h2 class="text-4xl font-extrabold">
Aplicativos vs seu próprio canal
</h2>
</div>


<div class="grid md:grid-cols-2 gap-8">

<div class="rounded-3xl p-8 bg-red-50">
<h3 class="text-2xl font-black mb-6">
Marketplace
</h3>

<div class="space-y-4 font-semibold">
<p>❌ Comissão alta</p>
<p>❌ Cliente pertence ao app</p>
<p>❌ Guerra de preços</p>
<p>❌ Dependência do algoritmo</p>
<p>❌ Menor margem</p>
</div>

</div>


<div class="rounded-3xl p-8 bg-green-50">
<h3 class="text-2xl font-black mb-6">
Seu canal
</h3>

<div class="space-y-4 font-semibold">
<p>✅ Cliente é seu</p>
<p>✅ Mais lucro por pedido</p>
<p>✅ Recompra direta</p>
<p>✅ Controle total</p>
<p>✅ Ativo próprio do negócio</p>
</div>

</div>

</div>

</div>
</section>



{{-- ================================================= --}}
{{-- ROI / SIMULAÇÃO --}}
{{-- ================================================= --}}

<section class="py-24 bg-white">
<div class="max-w-5xl mx-auto px-4">

<div class="rounded-[36px] bg-slate-900 text-white p-12 text-center shadow-2xl">

<span class="inline-block px-4 py-2 rounded-full bg-white/10 text-xs font-black uppercase mb-6">
Simulação real
</span>

<h2 class="text-4xl md:text-5xl font-extrabold leading-tight">
Uma pizzaria com 300 pedidos por mês pode deixar
<span class="text-red-500">R$45 mil por ano</span>
em comissões.
</h2>

<p class="mt-6 text-slate-300 text-lg">
300 pedidos/mês x R$55 de ticket = R$16.500. Com 23% de taxa, são R$3.795 por mês que poderiam virar lucro, marketing ou expansão.
</p>

<div class="mt-10 grid md:grid-cols-2 gap-6 text-left">
<div class="rounded-3xl bg-red-500/10 border border-red-400/20 p-6">
<p class="text-xs uppercase font-bold text-red-200">No app</p>
<p class="mt-3 text-4xl font-black text-red-300">R$45 mil</p>
<p class="mt-2 text-slate-300">em taxas por ano saindo do seu caixa.</p>
</div>
<div class="rounded-3xl bg-green-500/10 border border-green-400/20 p-6">
<p class="text-xs uppercase font-bold text-green-200">No seu canal</p>
<p class="mt-3 text-4xl font-black text-green-300">R$45 mil</p>
<p class="mt-2 text-slate-300">que ficam com você para lucro e crescimento.</p>
</div>
</div>

<div class="grid md:grid-cols-3 gap-5 mt-10">

<div class="rounded-3xl bg-white/5 p-6">
<p class="text-sm uppercase font-bold text-slate-400">
Ticket médio
</p>
<p class="text-4xl font-black mt-3">
R$55
</p>
</div>

<div class="rounded-3xl bg-white/5 p-6">
<p class="text-sm uppercase font-bold text-slate-400">
Taxas perdidas/ano
</p>
<p class="text-4xl font-black mt-3 text-red-400">
R$45 mil
</p>
</div>

<div class="rounded-3xl bg-white/5 p-6">
<p class="text-sm uppercase font-bold text-slate-400">
No seu canal
</p>
<p class="text-4xl font-black mt-3 text-green-400">
fica com você
</p>
</div>

</div>

</div>

</div>
</section>



{{-- ================================================= --}}
{{-- COMO FUNCIONA --}}
{{-- ================================================= --}}

<section id="como-funciona" class="py-24 bg-slate-50">

<div class="max-w-5xl mx-auto px-4">

<div class="text-center mb-16">
<h2 class="text-4xl font-extrabold">
Comece em 3 passos
</h2>
</div>


<div class="relative">

<div class="hidden md:block absolute top-10 left-[18%] right-[18%] h-[2px] step-line"></div>

<div class="grid md:grid-cols-3 gap-10 relative z-10">

@foreach([
['1','🍕','Monte seu cardápio'],
['2','📲','Compartilhe seu link'],
['3','💵','Receba pedidos direto']
] as [$n,$i,$t])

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

</div>

@endforeach

</div>

</div>

</div>
</section>



{{-- ================================================= --}}
{{-- WHY NOW --}}
{{-- ================================================= --}}

<section class="py-24 bg-white">

<div class="max-w-5xl mx-auto px-4">

<div class="rounded-[32px] p-12 bg-slate-900 text-white text-center">

<h2 class="text-4xl font-extrabold">
Quanto mais pedidos passam pelos apps,
mais margem você entrega.
</h2>

<p class="mt-6 text-slate-300 text-lg">
Quanto antes construir seu canal próprio,
mais cedo começa a transformar pedidos em ativo.
</p>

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
<p class="mt-4 text-slate-300">Fidelize no WhatsApp com Pix integrado e proteja sua margem nos próximos pedidos.</p>
</div>

</div>

</div>
</section>



{{-- ================================================= --}}
{{-- FAQ --}}
{{-- ================================================= --}}

<section class="py-24 bg-slate-50">

<div class="max-w-4xl mx-auto px-4">

<div class="text-center mb-14">
<h2 class="text-4xl font-extrabold">
Dúvidas comuns
</h2>
</div>

<div class="grid md:grid-cols-3 gap-6">

<div class="bg-white rounded-3xl p-7">
<h3 class="font-black mb-3">
Precisa saber tecnologia?
</h3>

<p class="text-slate-500">
Não. Tudo foi pensado para operação simples.
</p>
</div>


<div class="bg-white rounded-3xl p-7">
<h3 class="font-black mb-3">
Clientes baixam app?
</h3>

<p class="text-slate-500">
Não. Pedem direto pelo seu link.
</p>
</div>


<div class="bg-white rounded-3xl p-7">
<h3 class="font-black mb-3">
Posso continuar usando app?
</h3>

<p class="text-slate-500">
Sim. Use para aquisição e fidelize no seu canal.
</p>
</div>

</div>

</div>
</section>



{{-- ================================================= --}}
{{-- URGENCIA --}}
{{-- ================================================= --}}

<section class="py-16 bg-white">
<div class="max-w-4xl mx-auto px-4">
<div class="rounded-3xl border border-slate-200 bg-slate-50 p-8 text-center">
<p class="text-sm uppercase tracking-wide font-black text-red-600">Janela de margem</p>
<h3 class="mt-2 text-3xl font-extrabold text-slate-900">Taxas podem subir. Seu canal é um ativo.</h3>
<p class="mt-4 text-slate-600 text-lg">Quanto antes começar, mais pedidos você converte em margem própria.</p>
</div>
</div>
</section>



{{-- ================================================= --}}
{{-- CTA FINAL --}}
{{-- ================================================= --}}

<section class="close-gradient py-28 text-center text-white">

<div class="max-w-4xl mx-auto px-4">

<h2 class="text-5xl font-extrabold leading-tight">
Cada pedido no app custa margem.<br>
<span style="color:#DC2626;">
Cada pedido no seu canal constrói lucro.
</span>
</h2>

<p class="mt-8 text-xl text-slate-300">
Comece hoje seu canal próprio de pedidos.
</p>

@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="inline-flex mt-10 rounded-2xl px-10 py-5 text-lg font-black shadow-2xl hover:scale-105 transition"
style="background:#DC2626;"
>
Quero parar de pagar comissão
</a>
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

</div>
</footer>

<script>
(function(){

const range=document.getElementById('faturamentoMensal');
const faturamentoLabel=document.getElementById('faturamentoLabel');
const taxaApp=document.getElementById('taxaApp');
const taxaSistema=document.getElementById('taxaSistema');
const perdaDia=document.getElementById('perdaDia');
const perdaMensal=document.getElementById('perdaMensal');
const economiaAnual=document.getElementById('economiaAnual');
const taxaMarketplace=document.getElementById('taxaMarketplace');
const taxaSelecionada=document.getElementById('taxaSelecionada');

if(!range)return;

function br(v){
return new Intl.NumberFormat(
'pt-BR',
{
style:'currency',
currency:'BRL',
maximumFractionDigits:0
}
).format(v);
}

function update(){

let faturamento=Number(range.value);

let taxaSelecionadaValor=Number(taxaMarketplace?.value ?? 23)/100;

let app=faturamento*taxaSelecionadaValor;

let proprio=faturamento*.03;

let perdaMes=app-proprio;

let perdaPorDia=perdaMes/30;

let anual=perdaMes*12;

faturamentoLabel.textContent=br(faturamento);
taxaApp.textContent=br(app);
taxaSistema.textContent=br(proprio);
perdaDia.textContent=br(perdaPorDia);
perdaMensal.textContent=br(perdaMes);
economiaAnual.textContent=br(anual);

if(taxaSelecionada){
taxaSelecionada.textContent=`${Math.round(taxaSelecionadaValor*100)}%`;
}

}

range.addEventListener('input',update);

if(taxaMarketplace){
taxaMarketplace.addEventListener('change',update);
}

update();

})();
</script>

</body>
</html>
