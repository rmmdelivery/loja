<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Extrato Pedido #{{ $order->id }}</title>
    <style>
        :root {
            --paper-width: {{ (int) ($paperWidth ?? 80) }}mm;
            --font-size: {{ (int) ($paperWidth ?? 80) <= 60 ? '10px' : '11px' }};
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 10px;
            background: #f4f4f4;
            font-family: "Courier New", Consolas, monospace;
            font-size: var(--font-size);
            color: #111;
        }

        .toolbar {
            margin: 0 auto 10px;
            width: var(--paper-width);
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .toolbar a,
        .toolbar button {
            border: 1px solid #d1d5db;
            background: #fff;
            color: #111827;
            padding: 6px 8px;
            border-radius: 6px;
            text-decoration: none;
            font: inherit;
            cursor: pointer;
        }

        .ticket {
            width: var(--paper-width);
            margin: 0 auto;
            background: #fff;
            border: 1px dashed #9ca3af;
            padding: 10px;
        }

        .center { text-align: center; }
        .muted { color: #4b5563; }
        .line {
            border-top: 1px dashed #6b7280;
            margin: 8px 0;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: flex-start;
        }

        .item-name {
            max-width: 65%;
            word-break: break-word;
        }

        .item-value,
        .num {
            white-space: nowrap;
            text-align: right;
        }

        .value-wrap-2 {
            max-width: 65%;
            text-align: right;
            white-space: normal;
            word-break: break-word;
            overflow-wrap: anywhere;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .title {
            font-weight: 700;
            text-transform: uppercase;
        }

        @media print {
            @page { size: auto; margin: 0; }
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .no-print { display: none; }
            .ticket { border: 0; width: 100%; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span style="display:inline-flex;align-items:center;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;background:#ecfeff;color:#0f766e;">Pré-visualização para conferência</span>
        <button type="button" onclick="window.print()">Imprimir</button>
        <span style="display:inline-flex;align-items:center;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;background:#fff;color:#374151;">Perfil: {{ $profile ?? 'padrao' }}</span>
        @foreach(($commonPaperWidths ?? [58, 80]) as $width)
            <a href="{{ route('gerente.pedidos.receipt', ['order' => $order->id, 'paper' => $width, 'profile' => $profile ?? 'padrao']) }}" @class(['font-bold' => (int) ($paperWidth ?? 80) === (int) $width])>{{ $width }} mm</a>
        @endforeach
        <a href="{{ route('gerente.pedidos.print-settings') }}">Gerenciar perfis</a>
        <a href="{{ route('gerente.pedidos.index') }}">Voltar</a>
    </div>

    <div class="toolbar" style="margin-top:-4px;">
        <form method="GET" action="{{ route('gerente.pedidos.receipt', ['order' => $order->id]) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="profile" value="{{ $profile ?? 'padrao' }}" />
            <label for="paper" style="font-size:12px;color:#374151;">Largura personalizada (mm)</label>
            <input id="paper" name="paper" type="number" min="48" max="112" step="1" value="{{ (int) ($paperWidth ?? 80) }}" style="width:90px;border:1px solid #d1d5db;border-radius:6px;padding:6px 8px;font:inherit;" />
            <button type="submit">Aplicar</button>
        </form>
        <span style="display:inline-flex;align-items:center;padding:6px 8px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;">Faixa recomendada: 58-80 mm</span>
    </div>

    <div class="no-print" style="width:var(--paper-width);margin:0 auto 12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <form method="GET" action="{{ route('gerente.pedidos.receipt', ['order' => $order->id]) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <label for="profile" style="font-size:12px;color:#374151;">Perfil</label>
            <select id="profile" name="profile" style="border:1px solid #d1d5db;border-radius:6px;padding:6px 8px;font:inherit;">
                @foreach (($profiles ?? ['padrao' => 80]) as $profileName => $width)
                    <option value="{{ $profileName }}" @selected(($profile ?? 'padrao') === $profileName)>{{ $profileName }}</option>
                @endforeach
            </select>
            <button type="submit">Trocar perfil</button>
        </form>

        <form method="POST" action="{{ route('gerente.pedidos.print-settings.save') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            @csrf
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="profile_name" value="{{ $profile ?? 'padrao' }}">
            <input type="hidden" name="paper_width" value="{{ (int) ($paperWidth ?? 80) }}">
            <button type="submit">Salvar {{ (int) ($paperWidth ?? 80) }} mm no perfil</button>
        </form>
    </div>

    <section class="ticket">
        <div class="center">
            <div class="title">{{ $order->unit?->organization?->name ?? 'Loja' }}</div>
            <div>{{ $order->unit?->name ?? 'Filial' }}</div>
            <div class="muted">Extrato de compra e pagamento</div>
        </div>

        <div class="line"></div>

        <div class="row"><span>Pedido</span><strong>#{{ $order->id }}</strong></div>
        <div class="row"><span>Data</span><span class="num">{{ $order->created_at?->format('d/m/Y H:i') }}</span></div>
        <div class="row"><span>Cliente</span><span class="value-wrap-2">{{ $order->customer_name ?? $order->user?->name ?? '-' }}</span></div>
        @if($order->customer_phone)
            <div class="row"><span>Telefone</span><span class="num">{{ $order->customer_phone }}</span></div>
        @endif

        @php
            $delivery = is_array($order->delivery_snapshot) ? $order->delivery_snapshot : [];
            $logradouro = (string) data_get($delivery, 'logradouro', '');
            $numero = (string) data_get($delivery, 'numero', '');
            $bairro = (string) data_get($delivery, 'bairro', '');
            $complemento = trim((string) data_get($delivery, 'complemento', ''));
            $hasAddress = $logradouro !== '' || $numero !== '' || $bairro !== '' || $complemento !== '';
        @endphp

        @if($hasAddress)
            <div class="line"></div>
            <div class="title">Endereço de entrega</div>
            <div class="row"><span>Bairro</span><span class="num">{{ $bairro !== '' ? $bairro : '-' }}</span></div>
            <div class="row"><span>Logradouro</span><span class="value-wrap-2">{{ $logradouro !== '' ? $logradouro : '-' }}</span></div>
            <div class="row"><span>Número</span><span class="num">{{ $numero !== '' ? $numero : '-' }}</span></div>
            @if($complemento !== '')
                <div class="row"><span>Complemento</span><span class="value-wrap-2">{{ $complemento }}</span></div>
            @endif
        @endif

        <div class="line"></div>

        <div class="title">Itens</div>
        @forelse($order->items as $item)
            <div class="row">
                <span class="item-name">{{ (int) $item->quantity }}x {{ $item->product?->name ?? ('Produto #' . $item->product_id) }}</span>
                <span class="item-value">R$ {{ number_format((float) $item->total, 2, ',', '.') }}</span>
            </div>
        @empty
            <div class="muted">Sem itens registrados.</div>
        @endforelse

        <div class="line"></div>

        @php
            $deliveryFee = (float) data_get($order->delivery_snapshot, 'delivery_fee', 0);
            $itemsSubtotal = (float) data_get($order->delivery_snapshot, 'cart_subtotal', (float) $order->total - $deliveryFee);
            $payment = $order->payment;
        @endphp

        <div class="row"><span>Subtotal</span><strong>R$ {{ number_format($itemsSubtotal, 2, ',', '.') }}</strong></div>
        @if($deliveryFee > 0)
            <div class="row"><span>Entrega</span><strong>R$ {{ number_format($deliveryFee, 2, ',', '.') }}</strong></div>
        @endif
        <div class="row"><span>Total</span><strong>R$ {{ number_format((float) $order->total, 2, ',', '.') }}</strong></div>

        <div class="line"></div>

        <div class="title">Pagamento</div>
        <div class="row"><span>Status</span><span class="num">{{ $order->payment_status_label }}</span></div>
        <div class="row"><span>Método</span><span class="num">{{ strtoupper((string) ($order->payment_method ?? $payment?->payment_method ?? 'N/A')) }}</span></div>
        @if($order->payment_confirmed_at)
            <div class="row"><span>Confirmado em</span><span class="num">{{ $order->payment_confirmed_at->format('d/m/Y H:i') }}</span></div>
        @endif
        @if($payment?->mercado_pago_payment_id)
            <div class="row"><span>ID Mercado Pago</span><span class="value-wrap-2">{{ $payment->mercado_pago_payment_id }}</span></div>
        @endif

        <div class="line"></div>

        <div class="center muted">Emitido em {{ now()->format('d/m/Y H:i:s') }}</div>
        <div class="center muted">Papel {{ (int) ($paperWidth ?? 80) }} mm</div>
    </section>

    @if(!empty($autoPrint))
        <script>
            window.addEventListener('load', () => {
                window.print();
            });
        </script>
    @endif
</body>
</html>
