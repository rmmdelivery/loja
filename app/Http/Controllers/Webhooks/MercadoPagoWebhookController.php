<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessMercadoPagoWebhookPaymentJob;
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

        $signatureResult = $this->validateSignatureWithReason($request, $resourceId);

        if (! $signatureResult['valid']) {
            Log::channel('mercado-pago')->warning('Invalid webhook signature', [
                'reason'      => $signatureResult['reason'],
                'resource_id' => $resourceId,
                'has_x_signature' => $request->hasHeader('x-signature'),
                'has_x_request_id' => $request->hasHeader('x-request-id'),
                'ip' => $request->ip(),
                'simulation' => $isSimulation,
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
            ProcessMercadoPagoWebhookPaymentJob::dispatch($resourceId);

            return response()->json([
                'success' => true,
                'queued' => true,
                'payment_id' => $resourceId,
            ], 202);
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

        // live_mode: false indica envio de teste pelo painel do Mercado Pago
        $isLiveModeOff = $request->input('live_mode') === false || $request->input('live_mode') === 'false';

        return str_contains($topic, 'test') || $request->boolean('test') || $isLiveModeOff;
    }

    /** @return array{valid: bool, reason: string} */
    private function validateSignatureWithReason(Request $request, ?string $resourceId): array
    {
        $secret = trim((string) Config::get('mercado-pago.webhook_secret', ''));

        if ($secret === '') {
            return ['valid' => true, 'reason' => 'no_secret_configured'];
        }

        $signatureHeader = trim((string) $request->header('x-signature', ''));
        $requestId = trim((string) $request->header('x-request-id', ''));

        if ($signatureHeader === '') {
            return ['valid' => false, 'reason' => 'missing_x_signature_header'];
        }

        if ($requestId === '') {
            return ['valid' => false, 'reason' => 'missing_x_request_id_header'];
        }

        if ($resourceId === null) {
            return ['valid' => false, 'reason' => 'missing_resource_id'];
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

        if ($timestamp === '') {
            return ['valid' => false, 'reason' => 'missing_ts_in_x_signature'];
        }

        if ($signature === '') {
            return ['valid' => false, 'reason' => 'missing_v1_in_x_signature'];
        }

        $manifest = sprintf('id:%s;request-id:%s;ts:%s;', $resourceId, $requestId, $timestamp);
        $expectedSignature = hash_hmac('sha256', $manifest, $secret);

        if (! hash_equals($expectedSignature, $signature)) {
            return ['valid' => false, 'reason' => 'hmac_mismatch'];
        }

        return ['valid' => true, 'reason' => 'ok'];
    }

    private function hasValidSignature(Request $request, ?string $resourceId): bool
    {
        return $this->validateSignatureWithReason($request, $resourceId)['valid'];
    }
}
