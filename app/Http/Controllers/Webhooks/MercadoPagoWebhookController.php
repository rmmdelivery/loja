<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Unit;
use App\Services\MercadoPagoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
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
            app(MercadoPagoService::class)->applyPaymentStatus($payment, $order, $paymentData);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::channel('mercado-pago')->error('Webhook error', [
                'error' => $e->getMessage(),
                'payment_id' => $resourceId,
            ]);
            return response()->json(['error' => 'Internal webhook processing error'], 500);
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
            ?? $request->input('data.id')
            ?? $request->query('id')
            ?? $request->input('id');

        if ($resourceId === null) {
            return null;
        }

        $resourceId = (string) $resourceId;

        if (str_contains($resourceId, '/')) {
            $resourceId = (string) last(array_values(array_filter(explode('/', trim($resourceId, '/')))));
        }

        return $resourceId !== '' ? $resourceId : null;
    }

    private function isSimulationRequest(Request $request): bool
    {
        $topic = strtolower((string) ($request->query('topic') ?? $request->input('action') ?? ''));

        return str_contains($topic, 'test') || $request->boolean('test');
    }

    private function hasValidSignature(Request $request, ?string $resourceId): bool
    {
        $secret = trim((string) Config::get('mercado-pago.webhook_secret', ''));

        if ($secret === '') {
            return true;
        }

        $signatureHeader = trim((string) $request->header('x-signature', ''));
        $requestId = trim((string) $request->header('x-request-id', ''));

        if ($signatureHeader === '' || $requestId === '' || $resourceId === null) {
            return false;
        }

        $parts = collect(explode(',', $signatureHeader))
            ->mapWithKeys(function (string $part): array {
                [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

                return $key !== null && $value !== null
                    ? [trim($key) => trim($value)]
                    : [];
            });

        $timestamp = (string) ($parts->get('ts') ?? '');
        $signature = (string) ($parts->get('v1') ?? '');

        if ($timestamp === '' || $signature === '') {
            return false;
        }

        $manifest = sprintf('id:%s;request-id:%s;ts:%s;', $resourceId, $requestId, $timestamp);
        $expectedSignature = hash_hmac('sha256', $manifest, $secret);

        return hash_equals($expectedSignature, $signature);
    }

    private function getPaymentFromAPI(Unit $unit, string $paymentId): ?array
    {
        try {
            return app(MercadoPagoService::class)->getPaymentStatus($unit, $paymentId);
        } catch (\Throwable $exception) {
            Log::channel('mercado-pago')->error('Failed to fetch payment from Mercado Pago API', [
                'payment_id' => $paymentId,
                'unit_id' => $unit->id,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
