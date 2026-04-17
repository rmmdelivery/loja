<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MercadoPagoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        private readonly MercadoPagoService $mercadoPagoService
    )
    {
    }

    /**
     * Tela do pagamento via PIX (Mercado Pago)
     */
    public function show(Request $request, Order $order)
    {
        if ($request->user()) {
            $this->authorize('view', $order);
        } else {
            $this->ensureGuestCanAccessOrder($request, $order);
        }

        try {
            $order->loadMissing(['unit', 'payment', 'items.product']);
            $unit = $order->unit;

            // Se ainda não tem payment criado, criar via Mercado Pago
            if (!$order->mercado_pago_payment_id) {
                if (!$this->mercadoPagoService->isConnected($unit)) {
                    Log::warning('Unit not connected to Mercado Pago, PIX disabled', [
                        'order_id' => $order->id,
                        'unit_id' => $unit->id,
                    ]);

                    abort(503, 'Pix indisponivel no momento. A loja nao possui conexao ativa com o Mercado Pago.');
                }

                $paymentData = $this->mercadoPagoService->createPixPayment($unit, $order);

                return view('checkout.pix-mercado-pago', [
                    'order' => $order->fresh(['items.product', 'payment']),
                    'paymentData' => $paymentData,
                ]);
            }

            // Se já existe payment, exibir dados existentes
            $transactionData = $order->payment?->metadata['point_of_interaction']['transaction_data'] ?? [];

            $paymentData = [
                'id' => $order->mercado_pago_payment_id,
                'qr_code' => $transactionData['qr_code'] ?? null,
                'qr_code_base64' => $transactionData['qr_code_base64'] ?? null,
                'copy_and_paste' => $transactionData['copy_and_paste'] ?? ($transactionData['qr_code'] ?? null),
                'expiration_time' => 900,
            ];

            return view('checkout.pix-mercado-pago', [
                'order' => $order->fresh(['items.product', 'payment']),
                'paymentData' => $paymentData,
            ]);
        } catch (\Exception $e) {
            Log::error('Error showing payment page', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            abort(500, 'Erro ao gerar QR Code. Por favor, tente novamente.');
        }
    }

    private function ensureGuestCanAccessOrder(Request $request, Order $order): void
    {
        $allowedOrderIds = $request->session()->get('guest_allowed_order_ids', []);

        abort_unless(
            in_array($order->id, $allowedOrderIds, true) && $order->user_id === null,
            403,
            'Pedido não autorizado para esta sessão.'
        );
    }
}
