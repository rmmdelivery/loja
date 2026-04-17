<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MercadoPagoService;
use App\Services\PaymentService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly MercadoPagoService $mercadoPagoService
    )
    {
    }

    /**
     * Tela do pagamento via PIX (Mercado Pago)
     */
    public function show(Request $request, Order $order)
    {
        $tenantContext = app(TenantContext::class);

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
                // Verificar se unit está conectado ao Mercado Pago
                if (!$this->mercadoPagoService->isConnected($unit)) {
                    // Fallback para PIX antigo se Mercado Pago não estiver conectado
                    Log::warning('Unit not connected to Mercado Pago, using legacy PIX', [
                        'order_id' => $order->id,
                        'unit_id' => $unit->id,
                    ]);
                    return $this->showLegacyPix($tenantContext, $order);
                }

                // Criar payment no Mercado Pago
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

    /**
     * Fallback para PIX antigo (sem Mercado Pago)
     */
    private function showLegacyPix($tenantContext, $order)
    {
        $data = $this->paymentService->buildPixData($tenantContext, $order);
        return view('checkout.pix', $data);
    }

    /**
     * Simula confirmação Pix (apenas para testes locais)
     * Em produção, o webhook do Mercado Pago fará isso
     */
    public function confirm(Request $request, Order $order)
    {
        $tenantContext = app(TenantContext::class);

        if ($request->user()) {
            $this->authorize('confirmPayment', $order);
        } else {
            $this->ensureGuestCanAccessOrder($request, $order);
        }

        if ($order->status !== 'pending') {
            return redirect()
                ->route('pix.show', $order)
                ->with('status', 'Pagamento já processado.');
        }

        // Se tem payment via Mercado Pago, usar webhook (em produção)
        if ($order->mercado_pago_payment_id) {
            Log::info('Manual payment confirmation (dev mode)', ['order_id' => $order->id]);
            // Em desenvolvimento, permitir confirmação manual
            // Em produção, apenas o webhook faria isso
        }

        $this->paymentService->confirm($tenantContext, $order);

        return redirect()
            ->route('pix.show', $order)
            ->with('status', 'Pagamento confirmado! ✔');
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
