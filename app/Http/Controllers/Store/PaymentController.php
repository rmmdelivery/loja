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
    ) {}

    /**
     * Tela de seleção do método de pagamento (PIX interno + Cartão via Checkout Pro)
     */
    public function checkout(Request $request, Order $order)
    {
        if ($request->user()) {
            $this->authorize('view', $order);
        } else {
            $this->ensureGuestCanAccessOrder($request, $order);
        }

        $storeHomeUrl = $this->resolveTenantStoreUrl($order);

        $order->loadMissing(['unit', 'payment', 'items.product', 'items.beverage']);
        $unit = $order->unit;

        if (! $unit) {
            abort(404);
        }

        $paymentId = trim((string) $request->query('payment_id', ''));

        if ($paymentId !== '' && ctype_digit($paymentId)) {
            try {
                $this->mercadoPagoService->syncPaymentFromGateway($unit, $order, $paymentId);
                $order->refresh()->loadMissing(['payment']);
            } catch (\Throwable $exception) {
                Log::channel('mercado-pago')->warning('Failed to sync payment on checkout return', [
                    'order_id' => $order->id,
                    'payment_id' => $paymentId,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return view('checkout.payment-methods', [
            'order' => $order,
            'storeHomeUrl' => $storeHomeUrl,
            'cardCheckoutUrl' => route('payment.checkout.card', $order),
            'pixCheckoutUrl' => route('pix.show', $order),
        ]);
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

        $storeHomeUrl = $this->resolveTenantStoreUrl($order);

        try {
            $order->loadMissing(['unit', 'payment', 'items.product', 'items.beverage']);
            $unit = $order->unit;

            // Se ainda não tem payment criado, criar via Mercado Pago
            if (!$order->mercado_pago_payment_id) {
                $paymentData = $this->mercadoPagoService->createPixPayment($unit, $order);

                return view('checkout.pix-mercado-pago', [
                    'order' => $order->fresh(['items.product', 'items.beverage', 'payment']),
                    'paymentData' => $paymentData,
                    'storeHomeUrl' => $storeHomeUrl,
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
                'order' => $order->fresh(['items.product', 'items.beverage', 'payment']),
                'paymentData' => $paymentData,
                'storeHomeUrl' => $storeHomeUrl,
            ]);
        } catch (\Exception $e) {
            Log::error('Error showing payment page', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return view('checkout.pix-mercado-pago', [
                'order' => $order->fresh(['items.product', 'items.beverage', 'payment']),
                'paymentData' => [],
                'storeHomeUrl' => $storeHomeUrl,
                'paymentUnavailableMessage' => 'Sistema temporariamente sem cadastro do Mercado Pago. ' . $this->buildUserFacingPaymentError($e, 'pix'),
            ]);
        }
    }

    /**
     * Cria preferência Checkout Pro e redireciona para cartão (crédito/débito)
     */
    public function checkoutCard(Request $request, Order $order)
    {
        if ($request->user()) {
            $this->authorize('view', $order);
        } else {
            $this->ensureGuestCanAccessOrder($request, $order);
        }

        if (! (bool) config('mercado-pago.card_checkout_enabled', true)) {
            return redirect()
                ->route('payment.checkout', $order)
                ->with('error', 'Cartao temporariamente inativado. Retornando em breve.');
        }

        $order->loadMissing(['unit', 'items.product', 'items.beverage']);
        $unit = $order->unit;

        if (! $unit) {
            abort(404);
        }

        if ((string) $order->payment_status === 'approved' || (string) $order->status === 'paid') {
            return redirect()->route('payment.checkout', $order);
        }

        try {
            $checkoutUrl = route('payment.checkout', $order);
            $preference = $this->mercadoPagoService->createPreference($unit, $order, [
                'back_urls' => [
                    'success' => $checkoutUrl,
                    'pending' => $checkoutUrl,
                    'failure' => $checkoutUrl,
                ],
                'auto_return' => 'approved',
                'installments' => 1,
            ]);

            $initPoint = (string) ($preference['init_point'] ?? '');

            if ($initPoint === '') {
                $initPoint = (string) ($preference['sandbox_init_point'] ?? '');
            }

            if ($initPoint === '') {
                throw new \RuntimeException('Checkout Pro não retornou URL de pagamento.');
            }

            return redirect()->away($initPoint);
        } catch (\Throwable $exception) {
            Log::channel('mercado-pago')->error('Error creating Checkout Pro preference', [
                'order_id' => $order->id,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('payment.checkout', $order)
                ->with('error', $this->buildUserFacingPaymentError($exception, 'card'));
        }
    }

    private function resolveTenantStoreUrl(Order $order): ?string
    {
        $order->loadMissing('unit');

        $unitSlug = strtolower(trim((string) data_get($order, 'unit.slug', '')));
        if ($unitSlug === '') {
            return null;
        }

        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystems.com')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');
        $port = $isProduction
            ? config('tenancy.ports.production')
            : config('tenancy.ports.development');
        $portSuffix = ! empty($port) ? ":{$port}" : '';

        return "{$scheme}://{$unitSlug}.{$baseDomain}{$portSuffix}";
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

    private function buildUserFacingPaymentError(\Throwable $exception, string $context = 'pix'): string
    {
        $message = trim((string) $exception->getMessage());
        $normalizedMessage = strtolower($message);
        $isCardContext = strtolower($context) === 'card';

        if ($normalizedMessage === '') {
            return $isCardContext
                ? 'Cartao temporariamente inativado. Retornando em breve.'
                : 'Erro ao gerar QR Code. Por favor, tente novamente.';
        }

        if (str_contains($normalizedMessage, 'application_fee') || str_contains($normalizedMessage, 'marketplace')) {
            return 'A conta conectada no Mercado Pago ainda não está habilitada para retenção automática da comissão SaaS.';
        }

        if (str_contains($normalizedMessage, 'payer.email')) {
            return 'O e-mail informado para o pagamento é inválido. Revise o cadastro e tente novamente.';
        }

        if (str_contains($normalizedMessage, 'http is unavailable for request create_ti')) {
            return 'O Mercado Pago recusou a URL de notificação desta cobrança. O sistema já tenta contornar isso automaticamente; tente novamente em instantes.';
        }

        if (str_contains($normalizedMessage, 'collector user without key enabled for qr render')) {
            return 'A conta conectada no Mercado Pago ainda não está habilitada para gerar QR Code PIX. Ative uma chave PIX na conta conectada e tente novamente.';
        }

        return $isCardContext
            ? 'Cartao temporariamente inativado. Retornando em breve.'
            : 'Não foi possível gerar o QR Code do PIX no momento. Revise a conta conectada do Mercado Pago e tente novamente.';
    }
}
