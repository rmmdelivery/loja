<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\MercadoPagoService;
use App\Services\OrderDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MercadoPagoWebhookController extends Controller
{
    public function status()
    {
        return response()->json([
            'ok' => true,
            'service' => 'mercado-pago-webhook',
            'methods' => ['POST'],
        ]);
    }

    /**
     * Webhook do Mercado Pago
     * 
     * Mercado Pago envia eventos para este endpoint:
     * - payment (pagamento criado/alterado)
     * - plan (recorrência)
     * - subscription (assinatura)
     * 
     * Formato: POST /webhooks/mercado-pago?type=payment&id=1234567890
     */
    public function handle(Request $request)
    {
        $type = $this->extractType($request);
        $resourceId = $this->extractResourceId($request);
        $topic = (string) ($request->query('topic') ?? $request->input('action') ?? '');
        $isSimulation = $this->isSimulationRequest($request);

        Log::channel('mercado-pago')->info('Webhook received', [
            'type' => $type,
            'resource_id' => $resourceId,
            'topic' => $topic,
            'ip' => $request->ip(),
            'simulation' => $isSimulation,
        ]);

        if (! $this->hasValidSignature($request, $resourceId)) {
            Log::channel('mercado-pago')->warning('Invalid webhook signature', [
                'resource_id' => $resourceId,
                'ip' => $request->ip(),
            ]);

            if (! $isSimulation) {
                return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
            }
        }

        // Validar que é tipo payment
        if ($type !== 'payment' || !$resourceId) {
            Log::channel('mercado-pago')->warning('Invalid webhook type/id', ['type' => $type, 'id' => $resourceId]);

            if ($isSimulation) {
                return response()->json(['success' => true, 'message' => 'Simulation accepted'], 200);
            }

            return response()->json(['success' => false, 'message' => 'Invalid type'], 400);
        }

        try {
            // Encontrar payment no banco
            $payment = Payment::where('mercado_pago_payment_id', $resourceId)->first();

            if (!$payment) {
                Log::channel('mercado-pago')->warning('Payment not found', ['payment_id' => $resourceId]);

                if ($isSimulation) {
                    return response()->json(['success' => true, 'message' => 'Simulation accepted'], 200);
                }

                return response()->json(['success' => false], 404);
            }

            $order = $payment->order;
            $unit = $payment->unit;

            // Chamar API do Mercado Pago para obter status real
            $paymentData = $this->getPaymentFromAPI($unit, $resourceId);

            if (!$paymentData) {
                Log::channel('mercado-pago')->error('Failed to fetch payment from API', ['payment_id' => $resourceId]);
                return response()->json(['success' => false, 'message' => 'Failed to fetch payment'], 500);
            }

            // Processar mudança de status
            $this->processPaymentStatus($payment, $order, $paymentData);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::channel('mercado-pago')->error('Webhook error', [
                'error' => $e->getMessage(),
                'payment_id' => $resourceId,
            ]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function extractType(Request $request): ?string
    {
        $type = $request->query('type')
            ?? $request->input('type')
            ?? $request->query('topic');

        if ($type === null) {
            return null;
        }

        return (string) $type;
    }

    private function extractResourceId(Request $request): ?string
    {
        $resourceId = $request->query('data.id')
            ?? $request->query('id')
            ?? data_get($request->all(), 'data.id')
            ?? $request->input('id');

        if ($resourceId === null) {
            return null;
        }

        return (string) $resourceId;
    }

    private function isSimulationRequest(Request $request): bool
    {
        return $request->boolean('live_mode') === false
            || data_get($request->all(), 'live_mode') === false
            || trim((string) $request->header('x-signature', '')) === '';
    }

    private function hasValidSignature(Request $request, ?string $resourceId): bool
    {
        $secret = trim((string) Config::get('mercado-pago.webhook_secret', ''));

        if ($secret === '') {
            return true;
        }

        $xSignature = trim((string) $request->header('x-signature', ''));
        $xRequestId = trim((string) $request->header('x-request-id', ''));

        if ($xSignature === '' || $xRequestId === '' || $resourceId === null || $resourceId === '') {
            return false;
        }

        $signatureParts = collect(explode(',', $xSignature))
            ->mapWithKeys(function (string $part): array {
                [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

                return $key !== null && $value !== null
                    ? [trim($key) => trim($value)]
                    : [];
            });

        $timestamp = (string) ($signatureParts->get('ts') ?? '');
        $receivedHash = (string) ($signatureParts->get('v1') ?? '');

        if ($timestamp === '' || $receivedHash === '') {
            return false;
        }

        $normalizedResourceId = ctype_alnum($resourceId) ? strtolower($resourceId) : $resourceId;
        $manifest = sprintf('id:%s;request-id:%s;ts:%s;', $normalizedResourceId, $xRequestId, $timestamp);
        $expectedHash = hash_hmac('sha256', $manifest, $secret);

        return hash_equals($expectedHash, $receivedHash);
    }

    /**
     * Obter dados do payment da API do Mercado Pago
     */
    private function getPaymentFromAPI($unit, string $paymentId): ?array
    {
        $accessToken = app(MercadoPagoService::class)->resolveAccessToken($unit);

        if (! $accessToken) {
            Log::channel('mercado-pago')->error('Organization/unit not connected', ['unit_id' => $unit->id]);
            return null;
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
            ])->get('https://api.mercadopago.com/v1/payments/' . $paymentId);

            if (!$response->successful()) {
                Log::channel('mercado-pago')->error('API call failed', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);
                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::channel('mercado-pago')->error('Exception fetching payment', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Processar mudança de status do pagamento
     */
    private function processPaymentStatus($payment, $order, array $paymentData): void
    {
        $oldStatus = $payment->status;
        $newStatus = $paymentData['status'];

        Log::channel('mercado-pago')->info('Processing payment status change', [
            'order_id' => $order->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
        ]);

        DB::transaction(function () use ($payment, $order, $paymentData, $newStatus) {
            // Atualizar payment
            $payment->update([
                'status' => $newStatus,
                'metadata' => $paymentData,
            ]);

            switch ($newStatus) {
                case 'approved':
                    $this->handleApprovedPayment($payment, $order, $paymentData);
                    break;

                case 'denied':
                case 'cancelled':
                    $this->handleRejectedPayment($payment, $order);
                    break;

                case 'refunded':
                    $this->handleRefundedPayment($payment, $order, $paymentData);
                    break;

                case 'in_process':
                case 'pending':
                default:
                    Log::channel('mercado-pago')->info('Payment status pending/processing', [
                        'order_id' => $order->id,
                        'status' => $newStatus,
                    ]);
                    break;
            }
        });
    }

    /**
     * Pagamento aprovado
     */
    private function handleApprovedPayment($payment, $order, array $paymentData): void
    {
        $payment->markAsApproved();

        // Atualizar order
        $order->update([
            'status' => 'paid',
            'payment_status' => 'approved',
            'payment_confirmed_at' => now(),
        ]);

        Log::channel('mercado-pago')->info('Payment approved', [
            'order_id' => $order->id,
            'payment_id' => $payment->mercado_pago_payment_id,
        ]);

        // TODO: Notificar admin/cozinha que há novo pedido
        // TODO: Enviar email de confirmação ao cliente
    }

    /**
     * Pagamento rejeitado/cancelado
     */
    private function handleRejectedPayment($payment, $order): void
    {
        $payment->update(['status' => 'denied']);

        $order->update([
            'status' => 'cancelled',
            'payment_status' => 'denied',
        ]);

        Log::channel('mercado-pago')->info('Payment rejected', [
            'order_id' => $order->id,
            'reason' => $payment->metadata['status_detail'] ?? 'unknown',
        ]);

        // TODO: Notificar cliente sobre rejeição
        // TODO: Permitir tentar novo pagamento
    }

    /**
     * Pagamento reembolsado
     */
    private function handleRefundedPayment($payment, $order, array $paymentData): void
    {
        $refundId = $paymentData['refunds'][0]['id'] ?? null;
        $payment->markAsRefunded($refundId);

        $order->update([
            'status' => 'refunded',
            'payment_status' => 'refunded',
        ]);

        Log::channel('mercado-pago')->info('Payment refunded', [
            'order_id' => $order->id,
            'refund_id' => $refundId,
        ]);

        // TODO: Notificar cliente sobre reembolso
    }
}
