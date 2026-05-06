<!DOCTYPE html>

<html lang="pt-BR">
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

<title>Sistema de pedidos para delivery com Pix automático | Sem comissão</title>
<meta name="description" content="Tenha seu próprio sistema de pedidos com Pix automático e painel de produção. Pare de pagar até 30% por pedido. Comece grátis.">

@vite(['resources/css/app.css','resources/js/app.js'])

<style>
body{
    margin:0;
    font-family:Inter,system-ui,-apple-system,sans-serif;
    background:linear-gradient(135deg,#0F172A 0%,#1E3A5F 60%,#102B48 100%) fixed;
    color:#fff;
}

section{
    max-width:1100px;
    margin:auto;
    padding:60px 20px;
}

h1,h2{
    margin:0;
}

.cta{
    background:#DC2626;
    color:#fff;
    padding:16px 26px;
    border-radius:14px;
    font-weight:900;
    text-decoration:none;
    display:inline-block;
    transition:.2s;
    box-shadow:0 12px 30px rgba(220,38,38,.35);
}
.cta:hover{transform:scale(1.04);}

.card{
    background:#fff;
    color:#0F172A;
    border-radius:20px;
    padding:24px;
    box-shadow:0 20px 40px rgba(0,0,0,.3);
}

.grid{
    display:grid;
    gap:20px;
}
.grid-2{
    grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
}

.badge{
    display:inline-block;
    background:rgba(255,255,255,.1);
    padding:6px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
}

.highlight{
    color:#22c55e;
    font-weight:800;
}

.red{
    color:#f87171;
    font-weight:800;
}

input[type=range]{
    width:100%;
}

.box{
    background:#111827;
    padding:20px;
    border-radius:16px;
}

.small{
    font-size:13px;
    opacity:.7;
}

/* FADE-IN */
.fade-in{
    opacity:0;
    transform:translateY(20px);
    transition:all .6s ease;
}
.fade-in.visible{
    opacity:1;
    transform:translateY(0);
}

/* PULSE */
.pulse{
    animation:pulse 2s infinite;
}
@keyframes pulse{
    0%,100%{transform:scale(1);}
    50%{transform:scale(1.05);}
}

/* RANGE SLIDER */
input[type=range]{
    -webkit-appearance:none;
    width:100%;
    height:4px;
    background:#334155;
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

/* BOTÃO PRIMÁRIO */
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
    text-decoration:none;
}
.btn-primary:hover{transform:scale(1.04);}

.btn-google{
    background:#ffffff;
    color:#0f172a;
    border:1px solid rgba(148,163,184,.6);
    box-shadow:0 10px 24px rgba(15,23,42,.18);
}

.calc-surface{
    background:#172033;
    border:1px solid #2c3a52;
}

.calc-panel{
    background:#0f172a;
    border:1px solid #1e293b;
}

.calc-select{
    width:100%;
    border-radius:12px;
    border:1px solid #334155;
    background:#ffffff;
    padding:10px 14px;
    font-weight:600;
    color:#000000;
}

.calc-select option{
    background:#ffffff;
    color:#000000;
}

.calc-label{
    font-size:11px;
    font-weight:700;
    text-transform:uppercase;
    color:#94a3b8;
    margin:0;
}

.calc-value{
    margin-top:4px;
    font-size:18px;
    font-weight:900;
    color:#f8fafc;
}

.calc-negative{
    color:#f87171;
}

.calc-positive{
    color:#f8fafc;
}

.calc-metrics{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:8px;
    margin-top:16px;
}

@media (max-width: 720px){
    .calc-metrics{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

</style>

</head>

<body>

<!-- HERO -->

<section class="relative overflow-hidden text-white" style="padding:0; max-width:none;">

<div class="max-w-4xl mx-auto px-4 sm:px-6 pt-10 pb-10 lg:pt-12 lg:pb-12 text-center">

<div class="inline-flex mx-auto rounded-full bg-white/10 border border-white/20 px-4 py-2 text-xs font-bold uppercase tracking-wider text-blue-200 mb-6">
🍕 Simples de usar para pizzaria, hamburgueria, lanchonete e pastelaria
</div>

<p class="text-center font-bold mb-4" style="font-size:15px; color:#fbbf24; letter-spacing:-.01em;">
Você está pagando para vender o que já é seu.
</p>

<h1 class="mx-auto max-w-3xl text-center text-balance text-4xl md:text-5xl lg:text-5xl font-extrabold leading-tight tracking-tight">
Pare de perder até 30% em cada pedido no iFood
<span class="block mt-3 text-green-300 text-lg sm:text-xl lg:text-2xl font-semibold leading-tight">Receba pedidos direto no seu sistema com Pix automático e confirmação instantânea — sem depender de aplicativo</span>
</h1>

<p class="mt-4 text-base font-bold text-center" style="color:#86efac;">
Sem comissão abusiva. Mais lucro em cada pedido.
</p>

<div class="mt-8 flex flex-wrap justify-center gap-3">
@if(Route::has('register'))
<a
href="{{ route('register') }}"
class="btn-primary shadow-2xl"
style="background:#DC2626; color:#fff;"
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
<p style="margin-top:8px; font-size:11px; text-align:center; color:#94a3b8;">Leva menos de 1 minuto</p>

<p class="mt-4 text-sm text-red-300 font-semibold text-center">
R$30.000/mês = até R$2.700 saindo do seu caixa todo mês
</p>

<p class="mt-3 text-sm font-bold text-center" style="color:#cbd5f5;">
Você já vende todos os dias. O problema é quanto está ficando no aplicativo.
</p>

<p style="margin-top:6px; font-size:13px; color:#fca5a5; font-weight:700; text-align:center;">
Todo dia que passa, parte desse lucro não fica com você.
</p>

<p class="mt-3 text-xs text-center" style="color:#94a3b8;">
Teste grátis por 30 dias • sem cartão
</p>

</div>
</section>

<!-- CALCULADORA -->

<p style="text-align:center; font-weight:700; margin-top:12px; margin-bottom:0; color:#cbd5e1; font-size:13px;">
Veja quanto dinheiro está saindo do seu caixa agora:
</p>

<section id="calculadora" style="padding:12px 0 18px;">
<div style="max-width:768px; margin:auto; padding:0 20px;">

<div class="fade-in calc-surface" style="border-radius:24px; padding:14px 14px 16px;">

<div style="text-align:center;">

<span style="display:inline-block; border-radius:999px; background:rgba(255,255,255,.04); color:#cbd5e1; padding:5px 12px; font-size:10px; font-weight:800; text-transform:uppercase; margin-bottom:12px; border:1px solid #334155;">
Calculadora de taxas
</span>

<h2 style="font-size:22px; font-weight:900; margin:0; line-height:1.1;">Quanto você deixa no app hoje?</h2>

</div>

<div style="margin-top:12px; display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:8px; align-items:end;">

<div>
<label for="taxaMarketplace" style="display:block; font-size:10px; font-weight:700; text-transform:uppercase; color:#94a3b8; margin-bottom:6px;">
Taxa de marketplace
</label>
<select id="taxaMarketplace" class="calc-select">
<option value="12" selected>12% (padrão)</option>
<option value="20">20% (intermediário)</option>
<option value="30">30% (cenário agressivo)</option>
</select>
</div>

<div class="calc-panel" style="border-radius:16px; color:#fff; padding:10px 12px;">
<p class="calc-label">Taxa atual</p>
<p style="margin-top:4px; font-size:16px; font-weight:900; color:#f8fafc;"><span id="taxaSelecionada">12%</span></p>
</div>

</div>

<div style="margin-top:12px;">

<input
id="faturamentoMensal"
type="range"
min="5000"
max="100000"
step="1000"
value="30000"
>

<div style="margin-top:4px; text-align:center;">
<p id="faturamentoLabel" style="font-size:28px; font-weight:900; margin:0; color:#f8fafc;">R$30.000</p>
<p style="font-size:12px; color:#94a3b8; margin:4px 0 0;">Ajuste conforme seu faturamento real</p>
</div>

</div>

<div class="calc-metrics">

<div class="calc-panel" style="border-radius:16px; padding:12px 16px;">
<p class="calc-label">Taxas no app</p>
<p id="taxaApp" class="calc-value calc-negative">R$6.900</p>
</div>

<div class="calc-panel" style="border-radius:16px; padding:12px 16px;">
<p class="calc-label">Custo no seu canal</p>
<p id="taxaSistema" class="calc-value calc-positive">R$900</p>
</div>

<div class="calc-panel" style="border-radius:16px; padding:12px 16px;">
<p class="calc-label">Diferença por dia</p>
<p id="perdaDia" class="calc-value calc-negative">R$200</p>
</div>

<div class="calc-panel" style="border-radius:16px; padding:12px 16px; color:#fff;">
<p class="calc-label">Diferença por ano</p>
<p id="economiaAnual" class="calc-value">R$72.000</p>
</div>

</div>

<div class="calc-panel" style="margin-top:8px; border-radius:16px; padding:10px 12px; text-align:center;">
<p style="font-size:11px; text-transform:uppercase; font-weight:700; color:#94a3b8; margin:0;">Diferença por mês</p>
<p id="perdaMensal" class="pulse" style="font-size:22px; font-weight:900; color:#f87171; margin:4px 0 0;">R$6.000</p>
</div>

<div style="margin-top:12px; text-align:center;">

<div style="display:flex; flex-wrap:wrap; justify-content:center; gap:10px;">
<a id="ctaCalc" href="{{ route('register') }}" class="btn-primary" style="background:#DC2626; color:#fff;">
Recuperar R$6.000/mês agora
</a>

@if(Route::has('auth.google.redirect'))
<a href="{{ route('auth.google.redirect', ['intent' => 'register']) }}" class="btn-primary btn-google">
Criar conta com Google
</a>
@endif
</div>
<p style="margin-top:8px; font-size:11px; color:#94a3b8;">Leva menos de 1 minuto · sem cartão</p>

</div>

</div>
</div>
</section>

<!-- PROVA -->

<section style="padding:24px 0; max-width:none;">
<div style="max-width:420px; margin:auto; padding:0 20px;">

<p style="text-align:center; font-size:12px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.06em; margin:0 0 4px;">
Operação real — pedido recente
</p>
<p style="text-align:center; font-size:11px; color:#64748b; margin:0 0 16px;">
Atualizado automaticamente
</p>

<div style="background:#fff; border-radius:20px; overflow:hidden; box-shadow:0 20px 50px rgba(0,0,0,.35);">

<img
  src="/images/prova.jpeg"
  alt="Prova de pedido"
  loading="lazy"
  style="width:300px; height:270px; object-fit:cover; display:block; margin:0 auto;"
>

<div style="padding:16px 18px;">

<div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
<span style="font-size:14px; font-weight:700; color:#0f172a;">Calabresa Com Cebola
<span style="font-size:14px; font-weight:700; color:#0f172a;">R$ 69,90</span>
</div>

<div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid #f1f5f9;">
<span style="font-size:13px; color:#64748b;">Status</span>
<span style="font-size:13px; font-weight:700; color:#16a34a;">✓ Recebido</span>
</div>

<div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid #f1f5f9;">
<span style="font-size:13px; color:#64748b;">Pagamento</span>
<span style="font-size:13px; font-weight:700; color:#16a34a;">✓ Pix confirmado</span>
</div>

<div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0 0;">
<span style="font-size:13px; color:#64748b;">Produção</span>
<span style="font-size:13px; font-weight:700; color:#16a34a;">✓ Em andamento</span>
</div>

<div style="margin-top:14px; padding:12px 14px; background:#f0fdf4; border-radius:12px; border-left:3px solid #16a34a;">
<p style="font-size:13px; color:#374151; font-style:italic; margin:0 0 6px;">
"Em 30 dias economizei mais de R$4.200 em taxas."
</p>
<p style="font-size:11px; font-weight:700; color:#16a34a; margin:0;">— João, pizzaria delivery em Curitiba (pedido real)
</div>

<p style="text-align:center; font-size:13px; font-weight:700; color:#16a34a; margin:14px 0 0;">
Esse dinheiro agora fica no seu caixa.
</p>

</div>
</div>

</div>
</section>

<!-- FLOW -->

<section>
<h2 style="text-align:center; margin-bottom:8px;">Como funciona</h2>
<p style="text-align:center; color:#94a3b8; font-size:14px; margin-bottom:0;">Do pedido ao seu caixa — sem intervir em nada</p>

<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:20px; margin-top:28px; align-items:start;">

<div class="card" style="text-align:center; padding:28px 20px;">
<div style="background:#f1f5f9; border-radius:12px; padding:12px 14px; margin-bottom:16px; text-align:left; border:1px solid #e2e8f0; font-size:11px; color:#0f172a;">
  <p style="font-weight:700; margin:0 0 6px; font-size:12px; color:#475569;">cardápio · pizza · hamburguer · bebidas</p>
  <div style="display:flex; align-items:center; justify-content:space-between; padding:5px 0; border-bottom:1px solid #e2e8f0; margin-bottom:5px;">
    <span style="display:flex; align-items:center; gap:6px;"><img src="https://pub-70fee70a4fec40f78eb0808b3b18b982.r2.dev/organizations/3/units/3/products/calabresa-com-cebola-08d9340b-ea9e-4436-9b10-ef156cf7b1d7-400.webp" alt="Calabresa Com Cebola" loading="lazy" style="width:28px; height:28px; border-radius:6px; flex-shrink:0; object-fit:cover;">Calabresa Com Cebola</span>
    <span style="font-weight:700;">R$69,90</span>
  </div>
  <div style="background:#DC2626; border-radius:7px; padding:5px; text-align:center; color:#fff; font-weight:700; font-size:10px;">Confirmar pedido →</div>
</div>
<div style="font-size:36px; margin-bottom:12px;">🛒</div>
<h3 style="font-size:16px; font-weight:900; margin:0 0 8px;">1. Cliente pede direto — sem app e sem comissão abusiva</h3>
<p style="font-size:14px; color:#475569; margin:0;">Abre seu link, escolhe os produtos e monta o carrinho — sem instalar nada, sem login obrigatório.</p>
</div>

<div class="card" style="text-align:center; padding:28px 20px;">
<img src="https://http2.mlstatic.com/storage/pog-cm-admin/calm-assets/3_C_fondoA--320x208--042016a0--rebrand-mp.webp?refresh=1" alt="Pagamento via Pix confirmado" loading="lazy" style="width:100%; border-radius:12px; margin-bottom:16px; display:block;">
<h3 style="font-size:16px; font-weight:900; margin:0 0 8px;">2. Paga automaticamente via Pix</h3>
<p style="font-size:14px; color:#475569; margin:0;">Pagamento via Pix confirmado na hora — automático</p>
</div>

<div class="card" style="text-align:center; padding:28px 20px; border:2px solid #16a34a;">
<div style="background:#f0fdf4; border-radius:12px; padding:12px 14px; margin-bottom:16px; text-align:left; border:1px solid #bbf7d0; font-size:11px; color:#0f172a;">
  <p style="font-weight:700; margin:0 0 6px; font-size:12px; color:#16a34a;">📋 Novo pedido — já pago</p>
  <div style="display:flex; justify-content:space-between; padding-bottom:5px; margin-bottom:5px; border-bottom:1px solid #d1fae5;">
    <span>Pizza Calabresa Com Cebola</span><span style="font-weight:700; color:#16a34a;">✓ Pago</span>
  </div>
  <div style="display:flex; justify-content:space-between; align-items:center;">
    <span style="color:#64748b;">Status:</span>
    <span style="background:#dcfce7; color:#16a34a; border-radius:4px; padding:2px 7px; font-weight:700;">Em produção</span>
  </div>
</div>
<div style="font-size:36px; margin-bottom:12px;">📋</div>
<h3 style="font-size:16px; font-weight:900; margin:0 0 8px;">3. Você recebe já pago e pronto para produzir</h3>
<p style="font-size:14px; color:#475569; margin:0;">O pedido aparece no painel em tempo real. Pago, confirmado, pronto para preparo.</p>
<p style="font-size:13px; font-weight:700; color:#16a34a; margin-top:10px;">Cada pedido aumenta seu lucro</p>
</div>

</div>
</section>

<!-- HÍBRIDA -->

<section style="text-align:center;">
<h2>Use aplicativos para atrair. Use seu sistema para lucrar.</h2>

<p style="max-width:600px; margin:auto; margin-top:10px; color:#cbd5f5;">
Continue usando iFood para novos clientes.
Mas cada recompra pode ir direto para você — sem comissão abusiva.
</p>

<p style="max-width:600px; margin:auto; margin-top:10px; font-weight:700; color:#86efac;">
Aqui é onde fica sua margem.
</p>
</section>

<!-- COMPARATIVO -->

<section class="grid grid-2">
<div class="card">
<h3>Aplicativos</h3>
<p>Até 30% por pedido</p>
<p>Você paga até na recompra</p>
<p>Cliente não é seu</p>
</div>

<div class="card">
<h3>Seu sistema</h3>
<p>Taxa baixa fixa</p>
<p>Lucro em cada pedido</p>
<p>Cliente é seu</p>
<p style="margin-top:12px; font-weight:700; color:#16a34a;">Cada pedido agora aumenta seu lucro</p>
</div>
</section>

<!-- CTA FINAL -->

<section style="text-align:center;">
<h2>Você já viu quanto está perdendo</h2>

<p style="font-size:18px; font-weight:800; color:#f8fafc; margin:24px 0 6px;">
Você já viu o problema.
</p>
<p style="font-size:15px; font-weight:600; color:#fca5a5; margin:0 0 24px;">
Ignorar isso é continuar perdendo todos os dias.
</p>

<div style="display:flex; flex-wrap:wrap; justify-content:center; gap:10px;">
<a href="{{ route('register') }}" class="cta" style="margin-top:0;">
Criar meu sistema e começar a lucrar mais
</a>

@if(Route::has('auth.google.redirect'))
<a href="{{ route('auth.google.redirect', ['intent' => 'register']) }}" class="btn-primary btn-google">
Criar conta com Google
</a>
@endif
</div>
<p class="small" style="margin-top:8px;">Leva menos de 1 minuto · sem cartão</p>
</section>

<script>
(function(){

function br(v){
return new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL',maximumFractionDigits:0}).format(v);
}

const range         = document.getElementById('faturamentoMensal');
const elFaturamento = document.getElementById('faturamentoLabel');
const elTaxaApp     = document.getElementById('taxaApp');
const elSistema     = document.getElementById('taxaSistema');
const elDia         = document.getElementById('perdaDia');
const elMes         = document.getElementById('perdaMensal');
const elAnual       = document.getElementById('economiaAnual');
const elSelect      = document.getElementById('taxaMarketplace');
const elTaxaLabel   = document.getElementById('taxaSelecionada');
const elCta         = document.getElementById('ctaCalc');

if (!range) return;

const TAXA_PROPRIO = 0.03;

function animateValue(el, end, duration){
if(!el) return;
let startTime = null;
function step(now){
if(!startTime) startTime = now;
const p = Math.min((now - startTime) / duration, 1);
el.textContent = br(Math.floor(p * end));
if(p < 1) requestAnimationFrame(step);
}
requestAnimationFrame(step);
}

function update(){
const faturamento = Number(range.value);
const taxa = Number(elSelect?.value ?? 12) / 100;
const app    = faturamento * taxa;
const proprio = faturamento * TAXA_PROPRIO;
const dif    = app - proprio;
const dia    = dif / 30;
const anual  = dif * 12;

if(elFaturamento) elFaturamento.textContent = br(faturamento);
if(elTaxaApp)     elTaxaApp.textContent     = br(app);
if(elSistema)     elSistema.textContent     = br(proprio);
if(elDia)         elDia.textContent         = br(dia);
if(elAnual)       elAnual.textContent       = br(anual);
if(elTaxaLabel)   elTaxaLabel.textContent   = `${Math.round(taxa * 100)}%`;
if(elCta)         elCta.textContent         = `Recuperar ${br(dif)}/mês agora`;

animateValue(elMes, dif, 600);
}

range.addEventListener('input', update);
if(elSelect) elSelect.addEventListener('change', update);
update();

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
