<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\MercadoPagoService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessMercadoPagoWebhookPaymentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(
        private readonly string $mercadoPagoPaymentId,
    ) {
        $this->onQueue('payments');
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('mp-payment-webhook:' . $this->mercadoPagoPaymentId))
                ->expireAfter(120),
        ];
    }

    public function handle(MercadoPagoService $mercadoPagoService): void
    {
        $payment = Payment::query()
            ->where('mercado_pago_payment_id', $this->mercadoPagoPaymentId)
            ->first();

        if (! $payment) {
            $ingested = $mercadoPagoService->ingestPaymentByGatewayId($this->mercadoPagoPaymentId);

            if ($ingested) {
                Log::channel('mercado-pago')->info('Webhook payment ingested from gateway', [
                    'payment_id' => $this->mercadoPagoPaymentId,
                    'attempt' => $this->attempts(),
                ]);

                return;
            }

            Log::channel('mercado-pago')->warning('Queued webhook payment not found yet', [
                'payment_id' => $this->mercadoPagoPaymentId,
                'attempt' => $this->attempts(),
            ]);

            if ($this->attempts() < $this->tries) {
                $this->release(20);
            }

            return;
        }

        $payment->loadMissing(['order', 'unit']);
        $order = $payment->order;
        $unit = $payment->unit;

        if (! $order || ! $unit) {
            Log::channel('mercado-pago')->warning('Queued webhook payment missing order/unit relation', [
                'payment_id' => $this->mercadoPagoPaymentId,
                'order_exists' => $order !== null,
                'unit_exists' => $unit !== null,
            ]);

            return;
        }

        if (
            (int) $payment->order_id !== (int) $order->id
            || (int) $payment->organization_id !== (int) $order->organization_id
            || (int) $payment->unit_id !== (int) $order->unit_id
            || (int) $order->unit_id !== (int) $unit->id
            || (int) $order->organization_id !== (int) $unit->organization_id
        ) {
            Log::channel('mercado-pago')->critical('Queued webhook payment tenant mismatch detected', [
                'payment_id' => $this->mercadoPagoPaymentId,
                'payment_order_id' => $payment->order_id,
                'order_id' => $order->id,
                'payment_organization_id' => $payment->organization_id,
                'order_organization_id' => $order->organization_id,
                'unit_organization_id' => $unit->organization_id,
                'payment_unit_id' => $payment->unit_id,
                'order_unit_id' => $order->unit_id,
                'unit_id' => $unit->id,
            ]);

            return;
        }

        $paymentData = $mercadoPagoService->getPaymentStatus($unit, $this->mercadoPagoPaymentId);
        $mercadoPagoService->applyPaymentStatus($payment, $order, $paymentData);
    }
}
