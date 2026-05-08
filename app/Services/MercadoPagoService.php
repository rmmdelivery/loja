<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Unit;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MercadoPagoService
{
    private readonly string $apiUrl;
    private readonly string $mode;

    public function __construct()
    {
        $this->mode = Config::get('mercado-pago.mode', 'sandbox');
        $this->apiUrl = Config::get('mercado-pago.api_url', 'https://api.mercadopago.com');
    }

    /**
     * Criar um payment PIX no Mercado Pago
     *
     * @param Unit $unit - Unidade/pizzaria conectada
     * @param Order $order - Pedido a pagar
     * @return array ['id', 'qr_code', 'point_of_interaction']
     * @throws \Exception
     */
    public function createPixPayment(Unit $unit, Order $order): array
    {
        $this->assertUnitMatchesOrderTenant($unit, $order);

        $recipient = $this->resolvePayoutRecipient($unit);
        $accessToken = $this->resolveAccessToken($unit, allowEnvironmentFallback: true);

        if (! $accessToken) {
            throw new \Exception($this->buildMissingRecipientConnectionMessage($recipient['type']));
        }

        $platformFee = $this->calculateFee((float) $order->total, $unit);

        $payload = [
            'transaction_amount' => (float) $order->total,
            'description' => 'Pedido #' . $order->id,
            'payment_method_id' => 'pix',
            'payer' => [
                'email' => $this->resolvePayerEmail($order),
                'first_name' => explode(' ', $order->customer_name ?? 'Cliente')[0] ?? 'Cliente',
            ],
            'metadata' => [
                'order_id' => (string) $order->id,
                'organization_id' => (string) $order->organization_id,
                'unit_id' => (string) $order->unit_id,
                'payout_recipient_type' => $recipient['type'],
                'payout_recipient_id' => (string) $recipient['id'],
                'payout_recipient_name' => $recipient['name'],
                'saas_commission_percentage' => (string) $this->getPlatformCommissionPercentage($unit),
            ],
            'date_of_expiration' => $this->formatExpirationDate(
                now()->addSeconds((int) Config::get('mercado-pago.pix.expires_in', 900))
            ),
        ];

        if ($platformFee > 0) {
            $payload['application_fee'] = $platformFee;
        }

        $notificationUrl = $this->resolveNotificationUrl();

        if ($notificationUrl !== null) {
            $payload['notification_url'] = $notificationUrl;
        } else {
            Log::channel('mercado-pago')->warning('PIX payment created without notification_url', [
                'order_id' => $order->id,
                'mode' => $this->mode,
            ]);
        }

        Log::channel('mercado-pago')->info('Creating PIX payment', [
            'order_id' => $order->id,
            'payload' => $this->sanitizePaymentPayloadForLogs($payload),
        ]);

        try {
            $idempotencyKey = 'order_' . $order->id . '_' . now()->timestamp;
            $response = $this->sendCreatePaymentRequest($accessToken, $payload, $idempotencyKey);

            if (! $response->successful() && isset($payload['notification_url']) && $this->shouldRetryWithoutNotificationUrl($response)) {
                Log::channel('mercado-pago')->warning('Retrying PIX payment without notification_url after Mercado Pago rejection', [
                    'order_id' => $order->id,
                    'message' => $response->json('message') ?? $response->body(),
                    'notification_url' => $payload['notification_url'],
                ]);

                unset($payload['notification_url']);
                $response = $this->sendCreatePaymentRequest($accessToken, $payload, $idempotencyKey);
            }

            if (!$response->successful()) {
                Log::channel('mercado-pago')->error('Payment creation failed', [
                    'order_id' => $order->id,
                    'status' => $response->status(),
                    'response' => $this->sanitizeGatewayResponseForLogs($response->json()),
                ]);
                throw new \Exception('Erro ao criar payment: ' . $response->json('message'));
            }

            $data = $response->json();
            $normalizedStatus = $this->normalizePaymentStatus((string) ($data['status'] ?? 'pending'));
            $settlement = $this->buildSettlementSnapshot($unit, (float) $order->total, $data);

            // Salvar payment no banco
            Payment::create([
                'order_id' => $order->id,
                'organization_id' => $order->organization_id,
                'unit_id' => $order->unit_id,
                'mercado_pago_payment_id' => $data['id'],
                'payment_method' => 'pix',
                'status' => $normalizedStatus,
                'amount' => (float) $order->total,
                'platform_fee' => $settlement['platform_fee'],
                'mercado_pago_fee' => $settlement['mercado_pago_fee'],
                'seller_net_amount' => $settlement['seller_net_amount'],
                'payout_recipient_type' => $settlement['payout_recipient_type'],
                'payout_recipient_id' => $settlement['payout_recipient_id'],
                'payout_recipient_name' => $settlement['payout_recipient_name'],
                'metadata' => array_merge($data, ['settlement' => $settlement]),
            ]);

            // Atualizar order
            $order->update([
                'mercado_pago_payment_id' => $data['id'],
                'payment_status' => $normalizedStatus,
                'payment_method' => 'pix',
            ]);

            Log::channel('mercado-pago')->info('Payment created successfully', [
                'order_id' => $order->id,
                'payment_id' => $data['id'],
            ]);

            return [
                'id' => $data['id'],
                'qr_code' => $data['point_of_interaction']['transaction_data']['qr_code'] ?? null,
                'qr_code_base64' => $data['point_of_interaction']['transaction_data']['qr_code_base64'] ?? null,
                'copy_and_paste' => $data['point_of_interaction']['transaction_data']['copy_and_paste'] ?? null,
                'ticket_url' => $data['point_of_interaction']['transaction_data']['ticket_url'] ?? null,
                'expiration_time' => Config::get('mercado-pago.pix.expires_in', 900),
            ];
        } catch (\Exception $e) {
            Log::channel('mercado-pago')->error('Exception creating payment', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Criar preferência do Checkout Pro (cartão crédito/débito).
     *
     * @param array{back_urls?:array{success?:string,pending?:string,failure?:string},auto_return?:string,installments?:int} $options
     */
    public function createPreference(Unit $unit, Order $order, array $options = []): array
    {
        $this->assertUnitMatchesOrderTenant($unit, $order);

        $recipient = $this->resolvePayoutRecipient($unit);
        $accessToken = $this->resolveAccessToken($unit, allowEnvironmentFallback: true);

        if (! $accessToken) {
            throw new \Exception($this->buildMissingRecipientConnectionMessage($recipient['type']));
        }

        $order->loadMissing('items');

        $platformFee = $this->calculateFee((float) $order->total, $unit);
        $notificationUrl = $this->resolveNotificationUrl();
        $installments = max(1, (int) ($options['installments'] ?? 1));
        $backUrls = is_array($options['back_urls'] ?? null) ? $options['back_urls'] : [];

        $items = collect($order->items)
            ->map(function ($item): array {
                return [
                    'id' => (string) ($item->id ?? ''),
                    'title' => (string) ($item->item_name ?? 'Item do pedido'),
                    'quantity' => max(1, (int) ($item->quantity ?? 1)),
                    'currency_id' => 'BRL',
                    'unit_price' => round((float) ($item->unit_price ?? 0), 2),
                ];
            })
            ->filter(fn(array $item): bool => $item['unit_price'] > 0)
            ->values()
            ->all();

        if ($items === []) {
            $items = [[
                'id' => 'order-' . $order->id,
                'title' => 'Pedido #' . $order->id,
                'quantity' => 1,
                'currency_id' => 'BRL',
                'unit_price' => round((float) $order->total, 2),
            ]];
        }

        $payload = [
            'items' => $items,
            'payer' => [
                'email' => $this->resolvePayerEmail($order),
                'name' => (string) ($order->customer_name ?? 'Cliente'),
            ],
            'external_reference' => (string) $order->id,
            'metadata' => [
                'order_id' => (string) $order->id,
                'organization_id' => (string) $order->organization_id,
                'unit_id' => (string) $order->unit_id,
                'payout_recipient_type' => $recipient['type'],
                'payout_recipient_id' => (string) $recipient['id'],
                'payout_recipient_name' => $recipient['name'],
                'saas_commission_percentage' => (string) $this->getPlatformCommissionPercentage($unit),
                'application_fee' => (string) $platformFee,
            ],
            'auto_return' => (string) ($options['auto_return'] ?? 'approved'),
            'payment_methods' => [
                'installments' => $installments,
                'default_installments' => $installments,
                'excluded_payment_types' => [
                    ['id' => 'ticket'],
                    ['id' => 'atm'],
                    ['id' => 'bank_transfer'],
                    ['id' => 'crypto_transfer'],
                    ['id' => 'account_money'],
                ],
            ],
        ];

        if ($platformFee > 0) {
            $payload['marketplace_fee'] = $platformFee;
        }

        if ($notificationUrl !== null) {
            $payload['notification_url'] = $notificationUrl;
        }

        if ($backUrls !== []) {
            $payload['back_urls'] = array_filter([
                'success' => (string) ($backUrls['success'] ?? ''),
                'pending' => (string) ($backUrls['pending'] ?? ''),
                'failure' => (string) ($backUrls['failure'] ?? ''),
            ]);
        }

        Log::channel('mercado-pago')->info('Creating Checkout Pro preference', [
            'order_id' => $order->id,
            'has_notification_url' => isset($payload['notification_url']),
            'has_back_urls' => isset($payload['back_urls']),
            'marketplace_fee' => $payload['marketplace_fee'] ?? 0,
        ]);

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type' => 'application/json',
            'X-Idempotency-Key' => 'checkout_preference_order_' . $order->id . '_' . now()->timestamp,
        ])->post($this->apiUrl . '/checkout/preferences', $payload);

        if (! $response->successful()) {
            Log::channel('mercado-pago')->error('Checkout Pro preference creation failed', [
                'order_id' => $order->id,
                'status' => $response->status(),
                'response' => $this->sanitizeGatewayResponseForLogs($response->json()),
            ]);

            $mpMessage = $response->json('message') ?? $response->json('error') ?? 'falha desconhecida';
            $mpCause = $response->json('cause');
            $causeDetail = is_array($mpCause) ? ' | cause: ' . json_encode($mpCause) : '';
            throw new \Exception('Erro ao criar preferencia do Checkout Pro: ' . $mpMessage . $causeDetail);
        }

        $data = $response->json();

        return [
            'id' => $data['id'] ?? null,
            'init_point' => $data['init_point'] ?? null,
            'sandbox_init_point' => $data['sandbox_init_point'] ?? null,
        ];
    }

    /**
     * Obter status de um payment
     */
    public function getPaymentStatus(Unit $unit, string $paymentId): array
    {
        $accessToken = $this->resolveAccessToken($unit, allowEnvironmentFallback: true);

        if (! $accessToken) {
            throw new \Exception('Nenhum token do Mercado Pago foi configurado no tenant nem no ambiente.');
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
            ])->get($this->apiUrl . '/v1/payments/' . $paymentId);

            if (!$response->successful()) {
                throw new \Exception('Erro ao obter payment: ' . $response->json('message'));
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::channel('mercado-pago')->error('Exception getting payment status', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Confirmar pagamento (chamado pelo webhook ou manualmente)
     */
    public function confirmPayment(Order $order, array $paymentData): void
    {
        $payment = Payment::byMercadoPago($paymentData['id'])->first();

        if ($payment) {
            $this->applyPaymentStatus($payment, $order, $paymentData);
        }
    }

    public function reconcileOrderPayment(Order $order): bool
    {
        $order->loadMissing(['payment', 'unit.organization']);

        $payment = $order->payment;

        if (! $payment || ! filled($payment->mercado_pago_payment_id) || ! $order->unit) {
            return false;
        }

        try {
            $paymentData = $this->getPaymentStatus($order->unit, (string) $payment->mercado_pago_payment_id);
        } catch (\Throwable $exception) {
            Log::channel('mercado-pago')->warning('Failed to reconcile order payment', [
                'order_id' => $order->id,
                'payment_id' => $payment->mercado_pago_payment_id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }

        $currentGatewayStatus = $this->normalizePaymentStatus((string) ($payment->status ?? ''));
        $fetchedGatewayStatus = $this->normalizePaymentStatus((string) ($paymentData['status'] ?? ''));

        if ($fetchedGatewayStatus === '' || (
            $currentGatewayStatus === $fetchedGatewayStatus
            && (string) $order->payment_status === $fetchedGatewayStatus
            && ! ($fetchedGatewayStatus === 'approved' && $order->payment_confirmed_at === null)
        )) {
            return false;
        }

        $this->applyPaymentStatus($payment, $order, $paymentData);

        return true;
    }

    public function applyPaymentStatus(Payment $payment, Order $order, array $paymentData): void
    {
        $this->assertPaymentMatchesOrderTenant($payment, $order);

        $newStatus = $this->normalizePaymentStatus((string) ($paymentData['status'] ?? 'pending'));
        $order->loadMissing(['unit.organization']);
        $settlement = $this->buildSettlementSnapshot($order->unit, (float) $order->total, $paymentData);

        Log::channel('mercado-pago')->info('Applying payment status', [
            'order_id' => $order->id,
            'payment_id' => $payment->mercado_pago_payment_id,
            'old_status' => $payment->status,
            'new_status' => $newStatus,
        ]);

        DB::transaction(function () use ($payment, $order, $paymentData, $newStatus, $settlement): void {
            $payment->update([
                'status' => $newStatus,
                'platform_fee' => $settlement['platform_fee'],
                'mercado_pago_fee' => $settlement['mercado_pago_fee'],
                'seller_net_amount' => $settlement['seller_net_amount'],
                'payout_recipient_type' => $settlement['payout_recipient_type'],
                'payout_recipient_id' => $settlement['payout_recipient_id'],
                'payout_recipient_name' => $settlement['payout_recipient_name'],
                'metadata' => array_merge($paymentData, ['settlement' => $settlement]),
            ]);

            switch ($newStatus) {
                case 'approved':
                    $payment->markAsApproved();
                    $order->update([
                        'status' => 'paid',
                        'payment_status' => 'approved',
                        'payment_confirmed_at' => $order->payment_confirmed_at ?? now(),
                    ]);
                    break;

                case 'denied':
                case 'cancelled':
                    $order->update([
                        'status' => 'cancelled',
                        'payment_status' => $newStatus,
                    ]);
                    break;

                case 'refunded':
                    $payment->markAsRefunded((string) ($paymentData['refunds'][0]['id'] ?? ''));
                    $order->update([
                        'status' => 'refunded',
                        'payment_status' => 'refunded',
                    ]);
                    break;

                case 'in_process':
                case 'pending':
                default:
                    $order->update([
                        'payment_status' => $newStatus,
                    ]);
                    break;
            }
        });
    }

    public function syncPaymentFromGateway(Unit $unit, Order $order, string $paymentId): void
    {
        $paymentData = $this->getPaymentStatus($unit, $paymentId);
        $payment = Payment::query()
            ->where('mercado_pago_payment_id', $paymentId)
            ->first();

        if (! $payment) {
            $settlement = $this->buildSettlementSnapshot($unit, (float) $order->total, $paymentData);
            $normalizedStatus = $this->normalizePaymentStatus((string) ($paymentData['status'] ?? 'pending'));

            $payment = Payment::create([
                'order_id' => $order->id,
                'organization_id' => $order->organization_id,
                'unit_id' => $order->unit_id,
                'mercado_pago_payment_id' => $paymentId,
                'payment_method' => $this->resolvePaymentMethodFromGatewayData($paymentData),
                'status' => $normalizedStatus,
                'amount' => (float) ($paymentData['transaction_amount'] ?? $order->total),
                'platform_fee' => $settlement['platform_fee'],
                'mercado_pago_fee' => $settlement['mercado_pago_fee'],
                'seller_net_amount' => $settlement['seller_net_amount'],
                'payout_recipient_type' => $settlement['payout_recipient_type'],
                'payout_recipient_id' => $settlement['payout_recipient_id'],
                'payout_recipient_name' => $settlement['payout_recipient_name'],
                'metadata' => array_merge($paymentData, ['settlement' => $settlement]),
            ]);
        }

        if ((int) $payment->order_id !== (int) $order->id) {
            throw new DomainException('Integridade financeira violada: pagamento do gateway vinculado a outro pedido local.');
        }

        $this->applyPaymentStatus($payment, $order, $paymentData);
    }

    public function ingestPaymentByGatewayId(string $paymentId): bool
    {
        $accounts = \App\Models\MercadoPagoAccount::query()
            ->whereNotNull('access_token')
            ->get(['id', 'organization_id', 'unit_id', 'access_token']);

        foreach ($accounts as $account) {
            $token = (string) ($account->access_token ?? '');

            if ($token === '') {
                continue;
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])->get($this->apiUrl . '/v1/payments/' . $paymentId);

            if (! $response->successful()) {
                continue;
            }

            $paymentData = $response->json();
            $orderId = (int) ($paymentData['metadata']['order_id'] ?? $paymentData['external_reference'] ?? 0);

            if ($orderId <= 0) {
                return false;
            }

            $order = Order::query()->find($orderId);

            if (! $order) {
                return false;
            }

            $unit = Unit::query()->find($order->unit_id);

            if (! $unit) {
                return false;
            }

            $this->syncPaymentFromGateway($unit, $order, $paymentId);

            return true;
        }

        return false;
    }

    /**
     * Calcular comissão da plataforma
     */
    public function getDefaultPlatformCommissionPercentage(): float
    {
        $configuredValue = PlatformSetting::getValue('mercado_pago.default_platform_commission_percentage');

        if ($configuredValue !== null && is_numeric($configuredValue)) {
            return max(0, min(100, (float) $configuredValue));
        }

        return max(0, min(100, (float) Config::get('mercado-pago.platform_commission', 2.0)));
    }

    public function getPlatformCommissionPercentage(Unit $unit): float
    {
        return max(0, min(100, (float) $unit->getEffectiveCommissionPercentage()));
    }

    private function calculateFee(float $amount, Unit $unit): float
    {
        $percentage = $this->getPlatformCommissionPercentage($unit);

        return round(($amount * $percentage) / 100, 2);
    }

    public function buildSettlementSnapshot(Unit $unit, float $grossAmount, ?array $paymentData = null): array
    {
        $recipient = $this->resolvePayoutRecipient($unit);
        $applicationFee = $this->resolveMoneyValue($paymentData['application_fee'] ?? null)
            ?? $this->calculateFee($grossAmount, $unit);

        $totalPaid = $this->resolveMoneyValue($paymentData['transaction_details']['total_paid_amount'] ?? null)
            ?? $this->resolveMoneyValue($paymentData['transaction_amount'] ?? null)
            ?? round($grossAmount, 2);

        $netReceived = $this->resolveMoneyValue($paymentData['transaction_details']['net_received_amount'] ?? null);
        $feeDetailsTotal = collect($paymentData['fee_details'] ?? [])
            ->sum(fn($feeDetail) => (float) ($feeDetail['amount'] ?? 0));

        $mercadoPagoFee = $netReceived !== null
            ? max(0, round($totalPaid - $applicationFee - $netReceived, 2))
            : max(0, round($feeDetailsTotal, 2));

        $sellerNetAmount = $netReceived !== null
            ? round($netReceived, 2)
            : max(0, round($totalPaid - $applicationFee - $mercadoPagoFee, 2));

        return [
            'gross_amount' => round($grossAmount, 2),
            'platform_fee' => round($applicationFee, 2),
            'mercado_pago_fee' => round($mercadoPagoFee, 2),
            'seller_net_amount' => round($sellerNetAmount, 2),
            'payout_recipient_type' => $recipient['type'],
            'payout_recipient_id' => $recipient['id'],
            'payout_recipient_name' => $recipient['name'],
            'receiving_mode' => $recipient['type'] === 'organization'
                ? Organization::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION
                : Organization::MERCADO_PAGO_RECEIVING_MODE_UNIT,
            'platform_commission_percentage' => $this->getPlatformCommissionPercentage($unit),
        ];
    }

    private function resolvePayoutRecipient(Unit $unit): array
    {
        $organization = $unit->relationLoaded('organization')
            ? $unit->organization
            : $unit->organization()->first(['id', 'name']);

        if ($organization?->usesOrganizationMercadoPagoAccount()) {
            return [
                'type' => 'organization',
                'id' => (int) $organization->id,
                'name' => (string) $organization->name,
            ];
        }

        return [
            'type' => 'unit',
            'id' => (int) $unit->id,
            'name' => (string) $unit->name,
        ];
    }

    private function buildMissingRecipientConnectionMessage(string $recipientType): string
    {
        return $recipientType === 'organization'
            ? 'A organizacao precisa conectar a propria conta do Mercado Pago para receber os pedidos neste modo.'
            : 'A filial precisa conectar a propria conta do Mercado Pago para receber os pedidos neste modo.';
    }

    private function resolveMoneyValue(mixed $value): ?float
    {
        return is_numeric($value) ? round((float) $value, 2) : null;
    }

    private function normalizePaymentStatus(?string $status): string
    {
        return Order::normalizePaymentStatus($status) ?: 'pending';
    }

    private function resolvePaymentMethodFromGatewayData(array $paymentData): string
    {
        $paymentType = strtolower((string) ($paymentData['payment_type_id'] ?? ''));
        $paymentMethodId = strtolower((string) ($paymentData['payment_method_id'] ?? ''));

        if ($paymentMethodId === 'pix' || $paymentType === 'bank_transfer') {
            return 'pix';
        }

        if ($paymentType === 'debit_card') {
            return 'debit_card';
        }

        if ($paymentType === 'credit_card') {
            return 'credit_card';
        }

        return $paymentMethodId !== '' ? $paymentMethodId : 'checkout_pro';
    }

    private function assertUnitMatchesOrderTenant(Unit $unit, Order $order): void
    {
        if (
            (int) $unit->id !== (int) $order->unit_id
            || (int) $unit->organization_id !== (int) $order->organization_id
        ) {
            throw new DomainException('Integridade de tenant violada: unidade informada nao pertence ao pedido.');
        }
    }

    private function assertPaymentMatchesOrderTenant(Payment $payment, Order $order): void
    {
        if ((int) $payment->order_id !== (int) $order->id) {
            throw new DomainException('Integridade financeira violada: payment nao pertence ao pedido informado.');
        }

        if (
            (int) $payment->organization_id !== (int) $order->organization_id
            || (int) $payment->unit_id !== (int) $order->unit_id
        ) {
            throw new DomainException('Integridade financeira violada: tenant do payment difere do tenant do pedido.');
        }
    }

    private function sendCreatePaymentRequest(string $accessToken, array $payload, string $idempotencyKey): Response
    {
        return Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type' => 'application/json',
            'X-Idempotency-Key' => $idempotencyKey,
        ])->post($this->apiUrl . '/v1/payments', $payload);
    }

    private function shouldRetryWithoutNotificationUrl(Response $response): bool
    {
        $message = strtolower((string) ($response->json('message') ?? $response->body()));

        return str_contains($message, 'http is unavailable for request create_ti')
            || str_contains($message, 'http is unavailable');
    }

    private function sanitizePaymentPayloadForLogs(array $payload): array
    {
        return [
            'transaction_amount' => $payload['transaction_amount'] ?? null,
            'description' => $payload['description'] ?? null,
            'payment_method_id' => $payload['payment_method_id'] ?? null,
            'application_fee' => $payload['application_fee'] ?? null,
            'has_notification_url' => isset($payload['notification_url']),
            'metadata' => [
                'order_id' => $payload['metadata']['order_id'] ?? null,
                'organization_id' => $payload['metadata']['organization_id'] ?? null,
                'unit_id' => $payload['metadata']['unit_id'] ?? null,
                'payout_recipient_type' => $payload['metadata']['payout_recipient_type'] ?? null,
                'payout_recipient_id' => $payload['metadata']['payout_recipient_id'] ?? null,
                'saas_commission_percentage' => $payload['metadata']['saas_commission_percentage'] ?? null,
            ],
            'date_of_expiration' => $payload['date_of_expiration'] ?? null,
        ];
    }

    private function sanitizeGatewayResponseForLogs(mixed $response): mixed
    {
        if (! is_array($response)) {
            return $response;
        }

        $sanitized = $response;

        foreach (['access_token', 'refresh_token', 'payer'] as $key) {
            unset($sanitized[$key]);
        }

        return $sanitized;
    }

    /**
     * Verificar se unit está conectado ao Mercado Pago
     */
    public function isConnected(Unit $unit): bool
    {
        return filled($this->resolveAccessToken($unit));
    }

    public function resolveAccessToken(Unit $unit, bool $allowEnvironmentFallback = false): ?string
    {
        $organization = $unit->relationLoaded('organization')
            ? $unit->organization
            : $unit->organization()->first(['id']);

        if ($organization?->usesUnitMercadoPagoAccounts()) {
            $unitAccount = \App\Models\MercadoPagoAccount::query()
                ->where('unit_id', $unit->id)
                ->first();

            if ($unitAccount?->isConnected()) {
                return $unitAccount->access_token;
            }

            // Filial não conectada: aplica fallback do .env se permitido
            if (! $allowEnvironmentFallback && ! Config::get('mercado-pago.allow_environment_fallback', false)) {
                return null;
            }

            $envToken = (string) Config::get('mercado-pago.access_token', '');

            return filled($envToken) ? $envToken : null;
        }

        $orgAccount = $organization
            ? \App\Models\MercadoPagoAccount::query()
            ->where('organization_id', $organization->id)
            ->whereNull('unit_id')
            ->first()
            : null;

        if ($orgAccount?->isConnected()) {
            return $orgAccount->access_token;
        }

        if (! $allowEnvironmentFallback && ! Config::get('mercado-pago.allow_environment_fallback', false)) {
            return null;
        }

        $envToken = (string) Config::get('mercado-pago.access_token', '');

        return filled($envToken) ? $envToken : null;
    }

    /**
     * Gerar URL de autorização OAuth
     */
    public function getOAuthAuthorizationUrl(Unit|Organization $owner, string $scope = 'unit', array $stateContext = []): string
    {
        $clientId = trim((string) Config::get('mercado-pago.client_id', ''));
        $redirectUri = $this->resolveOAuthRedirectUri();

        if ($clientId === '' || $redirectUri === null) {
            throw new \RuntimeException('OAuth do Mercado Pago não configurado. Defina MERCADO_PAGO_CLIENT_ID e MERCADO_PAGO_REDIRECT_URI com uma URL HTTPS central.');
        }

        // PKCE (S256): evita falhas no token exchange quando a aplicacao exige PKCE.
        $codeVerifier = $this->generatePkceCodeVerifier();
        $codeChallenge = $this->generatePkceCodeChallenge($codeVerifier);
        $oauthScopes = trim((string) Config::get('mercado-pago.oauth_scopes', 'read write offline_access'));

        return Config::get('mercado-pago.oauth_url') . '?' . http_build_query([
            'client_id' => $clientId,
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'state' => encrypt(array_merge([
                'scope' => $scope,
                'id' => $owner->id,
                'pkce_verifier' => $codeVerifier,
            ], $stateContext)),
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'scope' => $oauthScopes,
        ]);
    }

    private function generatePkceCodeVerifier(): string
    {
        $raw = random_bytes(64);
        $base64Url = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');

        return substr($base64Url, 0, 128);
    }

    private function generatePkceCodeChallenge(string $codeVerifier): string
    {
        $hash = hash('sha256', $codeVerifier, true);

        return rtrim(strtr(base64_encode($hash), '+/', '-_'), '=');
    }

    public function hasOAuthConfiguration(): bool
    {
        return $this->getOAuthConfigurationDiagnostics()['ready'];
    }

    /**
     * @return array{ready:bool,missing:array<int,string>,client_id_present:bool,client_secret_present:bool,redirect_uri:?string,redirect_uri_valid:bool}
     */
    public function getOAuthConfigurationDiagnostics(): array
    {
        $clientId = trim((string) Config::get('mercado-pago.client_id', ''));
        $clientSecret = trim((string) Config::get('mercado-pago.client_secret', ''));
        $configuredRedirectUri = trim((string) Config::get('mercado-pago.redirect_uri', ''));
        $resolvedRedirectUri = $this->resolveOAuthRedirectUri();
        $missing = [];

        if ($clientId === '') {
            $missing[] = 'MERCADO_PAGO_CLIENT_ID';
        }

        if ($clientSecret === '') {
            $missing[] = 'MERCADO_PAGO_CLIENT_SECRET';
        }

        if ($configuredRedirectUri === '') {
            $missing[] = 'MERCADO_PAGO_REDIRECT_URI';
        } elseif ($resolvedRedirectUri === null) {
            $missing[] = 'MERCADO_PAGO_REDIRECT_URI inválida';
        }

        return [
            'ready' => $missing === [],
            'missing' => $missing,
            'client_id_present' => $clientId !== '',
            'client_secret_present' => $clientSecret !== '',
            'redirect_uri' => $configuredRedirectUri !== '' ? $configuredRedirectUri : null,
            'redirect_uri_valid' => $resolvedRedirectUri !== null,
        ];
    }

    private function resolvePayerEmail(Order $order): string
    {
        $email = trim((string) ($order->customer_email ?? ''));

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        return sprintf('pedido-%d@lojinha.com', $order->id);
    }

    private function formatExpirationDate(CarbonInterface $date): string
    {
        return $date->copy()->setTimezone(config('app.timezone', 'UTC'))->format('Y-m-d\TH:i:s.vP');
    }

    private function resolveNotificationUrl(): ?string
    {
        $configuredUrl = trim((string) Config::get('mercado-pago.webhook_url', ''));

        if ($configuredUrl !== '') {
            return $this->isValidHttpsWebhookUrl($configuredUrl) ? $configuredUrl : null;
        }

        // Gerar URL no domínio base (sem subdomain de tenant) para garantir que o Mercado Pago consiga entregar o webhook
        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) Config::get('tenancy.domains.production', 'ebdsystems.com')
            : (string) Config::get('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) Config::get('tenancy.schemes.production', 'https')
            : (string) Config::get('tenancy.schemes.development', 'http');
        $port = $isProduction
            ? (int) Config::get('tenancy.ports.production', 0)
            : (int) Config::get('tenancy.ports.development', 0);

        $webhookPath = (string) Config::get('mercado-pago.webhook_path', '/webhooks/mercado-pago');
        $portSuffix = ! empty($port) ? ":{$port}" : '';
        $generatedUrl = "{$scheme}://{$baseDomain}{$portSuffix}{$webhookPath}";

        return $this->isValidHttpsWebhookUrl($generatedUrl) ? $generatedUrl : null;
    }

    private function resolveOAuthRedirectUri(): ?string
    {
        $configuredUrl = trim((string) Config::get('mercado-pago.redirect_uri', ''));

        return $this->isValidHttpsWebhookUrl($configuredUrl) ? $configuredUrl : null;
    }

    private function isValidHttpsWebhookUrl(string $url): bool
    {
        $isProduction = app()->environment('production');

        // Em production, exigir HTTPS. Em development, permitir HTTP para localhost/testing.
        if ($isProduction && ! str_starts_with($url, 'https://')) {
            return false;
        }

        if (! $isProduction && ! (str_starts_with($url, 'https://') || str_starts_with($url, 'http://'))) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        // APIs externas costumam rejeitar hostnames com underscore, embora navegadores tolerem.
        if (str_contains($host, '_')) {
            return false;
        }

        return true;
    }
}
