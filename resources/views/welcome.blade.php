<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Pare de pagar comissões elevadas. Tenha seu próprio canal de pedidos.</title>

<meta
name="description"
content="Crie sua própria loja com Pix automático, entrega por raio e painel de pedidos. Sem depender de aplicativos."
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
Começar agora
</a>
@endif

</div>
</div>
</header>


{{-- ================================================= --}}
{{-- HERO --}}
{{-- ================================================= --}}

<section class="hero-gradient relative overflow-hidden text-white">

<div class="max-w-6xl mx-auto px-4 sm:px-6 py-20 lg:py-28">

<div class="grid lg:grid-cols-2 gap-16 items-center">

<div>

<div class="inline-flex rounded-full bg-white/10 border border-white/20 px-4 py-2 text-xs font-bold uppercase tracking-wider text-blue-200 mb-6">
🍕 Sistema completo para pizzarias e lanchonetes
</div>

<h1 class="text-5xl lg:text-6xl font-extrabold leading-[1.05] tracking-tight">
A cada pedido no app,<br>
você perde lucro.<br>
<span class="text-green-400">Tenha seu próprio canal e fique com o dinheiro.</span>
</h1>

<p class="mt-6 text-xl text-slate-300 max-w-xl leading-relaxed">
Seu cliente pede pelo WhatsApp, acessa seu cardápio e paga com Pix automático.
Simples, rápido e sem taxa abusiva.
</p>

<div class="mt-8 flex flex-wrap gap-4">

@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="rounded-2xl px-8 py-5 text-lg font-black shadow-2xl hover:scale-105 transition"
style="background:#DC2626;"
>
Começar sem pagar nada
</a>
@endif

<a
href="#como-funciona"
class="rounded-2xl border border-white/30 bg-white/10 px-8 py-5 font-bold backdrop-blur hover:bg-white/20 transition"
>
Ver como funciona
</a>

</div>

<p class="text-sm text-slate-400 mt-4">
Não substitui os apps. Funciona junto — aumentando seu lucro nas recompras.
</p>

<div class="mt-8 grid sm:grid-cols-3 gap-4 text-sm">

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-2xl font-black text-green-400">Mais lucro por pedido</p>
<p class="mt-1 font-semibold">sem taxas abusivas</p>
</div>

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-2xl font-black text-green-400">Pix automático</p>
<p class="mt-1 font-semibold">sem comprovante falso</p>
</div>

<div class="rounded-2xl bg-white/10 px-4 py-4">
<p class="text-2xl font-black text-green-400">Recupere pedidos perdidos</p>
<p class="mt-1 font-semibold">chame no WhatsApp</p>
</div>

</div>

<div class="mt-8 rounded-2xl bg-white/10 border border-white/20 p-4">
<p class="text-sm text-slate-300">
Use aplicativos para atrair novos clientes.<br>
Use seu próprio canal para vender com mais margem e fidelizar.
</p>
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
Calculadora de taxas
</span>

<h2 class="text-4xl font-extrabold">
Quanto você paga em taxas hoje?
</h2>

<p class="mt-4 text-slate-500">
Compare quanto fica no app e quanto sobra no seu próprio canal.
</p>

</div>

<div class="mt-8 grid md:grid-cols-2 gap-4">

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
Taxas no app
</p>
<p id="taxaApp" class="mt-3 text-3xl font-black text-red-600">
R$6.900
</p>
</div>

<div class="rounded-2xl bg-white p-6">
<p class="text-xs font-bold text-slate-500 uppercase">
Custo no seu canal
</p>
<p id="taxaSistema" class="mt-3 text-3xl font-black text-green-600">
R$900
</p>
</div>

<div class="rounded-2xl bg-red-50 p-6">
<p class="text-xs font-bold text-red-700 uppercase">
Diferença por dia
</p>
<p id="perdaDia" class="mt-3 text-3xl font-black text-red-700">
R$200
</p>
</div>

<div class="rounded-2xl bg-slate-900 p-6 text-white">
<p class="text-xs font-bold uppercase">
Diferença por ano
</p>
<p id="economiaAnual" class="mt-3 text-3xl font-black">
R$72.000
</p>
</div>

</div>

<div class="mt-6 rounded-2xl bg-red-50 border border-red-100 px-6 py-4 text-center">
<p class="text-sm uppercase font-bold text-red-700">Diferença por mês</p>
<p id="perdaMensal" class="text-4xl font-black text-red-700 mt-1">R$6.000</p>
<p class="text-sm text-red-600 mt-2 font-semibold">Esse valor está indo para o aplicativo — não para o seu lucro.</p>
</div>

@if(Route::has('register'))
<div class="mt-8 text-center">
<a
href="{{ route('register') }}"
class="inline-flex rounded-2xl px-8 py-4 text-base font-black text-white shadow-xl hover:scale-105 transition"
style="background:#DC2626;"
>
Começar sem pagar nada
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
Um sistema completo para sua operação
</h2>

<p class="mt-4 text-lg text-slate-500">
Não é só um link. É gestão de verdade.
</p>
</div>

<div class="grid md:grid-cols-3 gap-7">

@foreach([
['📋','Cardápio completo','Variações de tamanho, adicionais e combos configuráveis'],
['💳','Pix integrado','Confirmação automática de pagamento em tempo real'],
['🚚','Entrega por raio','Defina bairros, distâncias e taxas facilmente'],
['📊','Controle de pedidos','Acompanhe produção e entregas em tempo real'],
['🔥','Promoção do dia','Crie combos e ofertas com cálculo automático'],
['⚡','Pronto no mesmo dia','Cadastre e comece a receber pedidos hoje'],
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
{{-- SEGURANÇA PSICOLÓGICA --}}
{{-- ================================================= --}}

<section class="py-12 bg-white border-y border-slate-100">
<div class="max-w-4xl mx-auto px-4">
<div class="grid sm:grid-cols-4 gap-6 text-center">

<div>
<p class="text-2xl font-black text-green-600">Sem mensalidade</p>
<p class="text-sm text-slate-500 mt-1">para começar</p>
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
<h2 class="text-4xl font-extrabold">
Aplicativos vs seu próprio canal
</h2>
</div>

<div class="grid md:grid-cols-2 gap-8">

<div class="rounded-3xl p-8 bg-red-50">
<h3 class="text-2xl font-black mb-6">
Aplicativos
</h3>

<div class="space-y-4 font-semibold">
<p>❌ Comissão alta em cada pedido</p>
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

<h3 class="text-3xl font-extrabold mt-3">
Você está perdendo pedidos todos os dias — sem saber.
</h3>

<p class="mt-4 text-slate-300 max-w-2xl mx-auto">
Se o cliente não finaliza o pagamento, você vê isso em tempo real
e pode chamar no WhatsApp para fechar a venda.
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

<div class="rounded-[32px] bg-slate-900 text-white p-12 text-center">

<span class="inline-block px-4 py-2 rounded-full bg-white/10 text-xs font-black uppercase mb-6">
Maior objeção resolvida
</span>

<h2 class="text-4xl font-extrabold">
Você não precisa sair dos aplicativos
</h2>

<p class="mt-6 text-lg text-slate-300 max-w-2xl mx-auto">
Continue usando iFood e outros apps para atrair novos clientes.<br>
Mas transforme cada pedido em um cliente direto no seu WhatsApp —<br>
sem pagar comissão nas recompras.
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
<h2 class="text-4xl font-extrabold">
Comece a receber pedidos hoje
</h2>
<p class="mt-4 text-slate-500 text-lg">3 passos simples. Sem complicação.</p>
</div>

<div class="relative">

<div class="hidden md:block absolute top-10 left-[18%] right-[18%] h-[2px] step-line"></div>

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
<h2 class="text-4xl font-extrabold">
Dúvidas comuns
</h2>
</div>

<div class="grid md:grid-cols-3 gap-6">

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

<section class="close-gradient py-28 text-center text-white">

<div class="max-w-4xl mx-auto px-4">

<h2 class="text-5xl font-extrabold leading-tight">
Comece hoje e pare de perder<br>
<span style="color:#DC2626;">
dinheiro em cada pedido
</span>
</h2>

<p class="mt-8 text-xl text-slate-300">
Seu próprio canal. Sem depender de apps. Pronto no mesmo dia.
</p>

<div class="mt-8 flex flex-wrap justify-center gap-4 text-sm text-slate-400">
<span>✔ Sem mensalidade para começar</span>
<span>✔ Sem fidelidade</span>
<span>✔ Pix automático incluso</span>
</div>

@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="inline-flex mt-10 rounded-2xl px-10 py-5 text-lg font-black shadow-2xl hover:scale-105 transition"
style="background:#DC2626;"
>
Começar sem pagar nada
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

const range = document.getElementById('faturamentoMensal');
const faturamentoLabel = document.getElementById('faturamentoLabel');
const taxaApp = document.getElementById('taxaApp');
const taxaSistema = document.getElementById('taxaSistema');
const perdaDia = document.getElementById('perdaDia');
const perdaMensal = document.getElementById('perdaMensal');
const economiaAnual = document.getElementById('economiaAnual');
const taxaMarketplace = document.getElementById('taxaMarketplace');
const taxaSelecionada = document.getElementById('taxaSelecionada');

if (!range) return;

function br(v) {
return new Intl.NumberFormat('pt-BR', {
style: 'currency',
currency: 'BRL',
maximumFractionDigits: 0
}).format(v);
}

function update() {
const faturamento = Number(range.value);
const taxaValor = Number(taxaMarketplace?.value ?? 23) / 100;
const app = faturamento * taxaValor;
const proprio = faturamento * 0.03;
const diferenca = app - proprio;
const diferencaDia = diferenca / 30;
const anual = diferenca * 12;

faturamentoLabel.textContent = br(faturamento);
taxaApp.textContent = br(app);
taxaSistema.textContent = br(proprio);
perdaDia.textContent = br(diferencaDia);
perdaMensal.textContent = br(diferenca);
economiaAnual.textContent = br(anual);

if (taxaSelecionada) {
taxaSelecionada.textContent = `${Math.round(taxaValor * 100)}%`;
}
}

range.addEventListener('input', update);

if (taxaMarketplace) {
taxaMarketplace.addEventListener('change', update);
}

update();

})();
</script>

</body>
</html>
