@extends('layouts.app')

@section('content')
@php
    $paymentUnavailableMessage = trim((string) ($paymentUnavailableMessage ?? ''));
    $qrCodeBase64 = data_get($paymentData, 'qr_code_base64');
    $qrCode = data_get($paymentData, 'qr_code');
    $copyAndPaste = data_get($paymentData, 'copy_and_paste', $qrCode);
    $expirationTime = (int) data_get($paymentData, 'expiration_time', 0);
@endphp
<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">
                🎉 Seu pedido foi confirmado!
            </h1>
            <p class="text-gray-600 mt-2">
                Pedido #{{ $order->id }}
            </p>
        </div>

        <!-- Resumo do Pedido -->
        <div class="bg-white border border-gray-200 rounded-lg p-6 mb-8">
            <h2 class="text-xl font-semibold mb-4">Resumo do Pedido</h2>
            @php
                $deliveryFee = (float) data_get($order->delivery_snapshot, 'delivery_fee', 0);
                $cartSubtotal = (float) data_get($order->delivery_snapshot, 'cart_subtotal', (float) $order->total - $deliveryFee);
            @endphp

            <div class="space-y-2 mb-6">
                @foreach($order->items as $item)
                    <div class="flex justify-between gap-3">
                        <div>
                            <div>{{ $item->quantity }}x {{ $item->display_name }}</div>
                            @if($item->display_subtitle)
                                <div class="text-xs text-gray-500">{{ $item->display_subtitle }}</div>
                            @endif
                        </div>
                        <span class="font-semibold whitespace-nowrap">R$ {{ number_format($item->total, 2, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-gray-200 pt-4">
                @if($deliveryFee > 0)
                    <div class="mb-3 flex justify-between text-sm text-gray-600">
                        <span>Subtotal dos itens</span>
                        <span>R$ {{ number_format($cartSubtotal, 2, ',', '.') }}</span>
                    </div>
                    <div class="mb-3 flex justify-between text-sm text-gray-600">
                        <span>Entrega</span>
                        <span>R$ {{ number_format($deliveryFee, 2, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-lg font-bold">
                    <span>Total:</span>
                    <span class="text-2xl text-green-600">R$ {{ number_format($order->total, 2, ',', '.') }}</span>
                </div>
            </div>

            @if($order->customer_name)
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <p class="text-sm text-gray-600">
                        <strong>Cliente:</strong> {{ $order->customer_name }}
                    </p>
                    @if($order->customer_email)
                        <p class="text-sm text-gray-600">
                            <strong>Email:</strong> {{ $order->customer_email }}
                        </p>
                    @endif
                    @if($order->customer_phone)
                        <p class="text-sm text-gray-600">
                            <strong>Telefone:</strong> {{ $order->customer_phone }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <!-- Seção de Pagamento -->
        <div class="bg-gray-50 border-2 border-purple-500 rounded-lg p-8">
            <h2 class="text-2xl font-bold text-center mb-6">
                💳 Complete o Pagamento
            </h2>

            @if($paymentUnavailableMessage !== '')
                <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-900">
                    <p class="font-semibold">Aviso</p>
                    <p class="mt-1 text-sm">{{ $paymentUnavailableMessage }}</p>
                    <a
                        href="{{ route('welcome') }}"
                        class="mt-3 inline-flex items-center rounded-md border border-amber-300 bg-white px-3 py-2 text-sm font-medium text-amber-900 transition hover:bg-amber-100"
                    >
                        Voltar para a vitrine
                    </a>
                </div>
            @endif

            <div class="bg-white p-8 rounded-lg mb-6">
                <!-- QR Code -->
                @if($paymentUnavailableMessage !== '')
                    <div class="text-center mb-2">
                        <p class="text-sm text-gray-600">
                            O pagamento via PIX está temporariamente indisponível para esta loja.
                        </p>
                    </div>
                @elseif($qrCodeBase64)
                    <div class="text-center mb-6">
                        <img
                            src="data:image/png;base64,{{ $qrCodeBase64 }}"
                            alt="QR Code PIX"
                            class="w-64 h-64 mx-auto border-2 border-gray-300 rounded-lg"
                        >
                        <p class="text-gray-600 mt-4 text-sm">
                            Digitalize o código QR com seu telefone
                        </p>
                    </div>
                @elseif($qrCode)
                    <div class="text-center mb-6">
                        <p class="text-gray-600 text-sm bg-yellow-50 border border-yellow-200 p-4 rounded">
                            QR Code não estava disponível em formato base64
                        </p>
                    </div>
                @endif

                <!-- Chave Pix Copia e Cola -->
                @if($copyAndPaste)
                    <div class="mb-6 border-t border-gray-200 pt-6">
                        <h3 class="font-semibold text-gray-700 mb-3">
                            📋 Ou copie a chave PIX (Copia e Cola)
                        </h3>
                        <div class="flex gap-2">
                            <input
                                type="text"
                                readonly
                                value="{{ $copyAndPaste }}"
                                class="flex-1 px-4 py-2 bg-gray-100 border border-gray-300 rounded text-sm font-mono"
                                id="pixKey"
                            >
                            <button
                                onclick="copyToClipboard('pixKey')"
                                class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700 transition"
                            >
                                Copiar
                            </button>
                        </div>
                    </div>
                @endif

                <!-- Tempo de Expiração -->
                @if($expirationTime > 0)
                    <div class="bg-orange-50 border border-orange-200 p-4 rounded text-center">
                        <p class="text-sm text-orange-800">
                            ⏰ <strong>Validade:</strong> {{ floor($expirationTime / 60) }} minutos
                        </p>
                    </div>
                @endif
            </div>

            <!-- Checklist de Pagamento -->
            @if($paymentUnavailableMessage === '')
                <div class="bg-blue-50 border border-blue-200 p-4 rounded">
                    <h3 class="font-semibold text-blue-800 mb-3">✅ Como Pagar</h3>
                    <ul class="space-y-2 text-sm text-blue-800">
                        <li>1️⃣ Abra seu app de banco ou carteira digital</li>
                        <li>2️⃣ Escolha a opção <strong>PIX</strong></li>
                        <li>3️⃣ Digitalize o QR Code com sua câmera</li>
                        <li>4️⃣ Confirme a transferência</li>
                        <li>5️⃣ Acesse seu pedido quando receber a confirmação</li>
                    </ul>
                </div>
            @endif

            <!-- Status -->
            @if($order->payment_status === 'pending')
                <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded text-center">
                    <p class="text-yellow-800">
                        <strong>❌ Aguardando pagamento...</strong>
                    </p>
                    <p class="text-sm text-yellow-700 mt-2">
                        A página será atualizada automaticamente após o pagamento.
                    </p>
                </div>
            @elseif($order->payment_status === 'approved')
                <div class="mt-6 p-4 bg-green-50 border border-green-200 rounded text-center">
                    <p class="text-green-800 font-semibold">
                        ✅ Pagamento confirmado!
                    </p>
                    <a href="{{ route('home') }}" class="mt-3 inline-block px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                        Voltar à Vitrine
                    </a>
                </div>
            @endif
        </div>

    </div>
</div>

<!-- Auto-refresh a cada 5 segundos se pagamento pendente -->
@if($order->payment_status === 'pending' && $paymentUnavailableMessage === '')
    <script>
        setTimeout(() => {
            location.reload();
        }, 5000);
    </script>
@endif

<!-- Copiar para clipboard -->
<script>
    function copyToClipboard(elementId) {
        const element = document.getElementById(elementId);
        element.select();
        document.execCommand('copy');

        const btn = event.target;
        const originalText = btn.textContent;
        btn.textContent = '✅ Copiado!';
        setTimeout(() => {
            btn.textContent = originalText;
        }, 2000);
    }
</script>
@endsection
