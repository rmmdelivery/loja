@extends('layouts.app')

@section('content')
@php
    $isApproved = (string) ($order->payment_status ?? '') === 'approved' || (string) ($order->status ?? '') === 'paid';
@endphp
<div class="container mx-auto px-4 py-8">
    <div class="mx-auto max-w-2xl">
        <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-gray-800">Escolha como pagar</h1>
            <p class="mt-2 text-gray-600">Pedido #{{ $order->id }} · Total R$ {{ number_format((float) $order->total, 2, ',', '.') }}</p>
            @if(!empty($storeHomeUrl))
                <div class="mt-4">
                    <a
                        href="{{ $storeHomeUrl }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                    >
                        Voltar para loja
                    </a>
                </div>
            @endif
        </div>

        @if(session('error'))
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if($isApproved)
            <div class="rounded-lg border border-green-200 bg-green-50 p-5 text-green-800">
                <p class="font-semibold">Pagamento confirmado</p>
                <p class="mt-1 text-sm">Seu pedido já está pago e em processamento.</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                <a
                    href="{{ $pixCheckoutUrl }}"
                    class="group rounded-xl border border-emerald-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow"
                >
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">PIX</p>
                    <h2 class="mt-2 text-xl font-bold text-gray-900">Pagamento instantâneo</h2>
                    <p class="mt-2 text-sm text-gray-600">QR Code e Copia e Cola no fluxo interno atual.</p>
                    <span class="mt-4 inline-flex text-sm font-semibold text-emerald-700">Ir para PIX</span>
                </a>

                <a
                    href="{{ $cardCheckoutUrl }}"
                    class="group rounded-xl border border-blue-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow"
                >
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Cartão</p>
                    <h2 class="mt-2 text-xl font-bold text-gray-900">Crédito e débito</h2>
                    <p class="mt-2 text-sm text-gray-600">Checkout Pro do Mercado Pago com 1x sem parcelamento.</p>
                    <span class="mt-4 inline-flex text-sm font-semibold text-blue-700">Ir para Cartão</span>
                </a>
            </div>

            <p class="mt-5 text-xs text-gray-500">
                Se você sair agora, pode voltar depois para este pedido e continuar o pagamento sem recriar o carrinho.
            </p>
        @endif
    </div>
</div>
@endsection
