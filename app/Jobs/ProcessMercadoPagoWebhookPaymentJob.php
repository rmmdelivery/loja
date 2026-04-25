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

    public string $queue = 'payments';

    public int $tries = 5;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(
        private readonly string $mercadoPagoPaymentId,
    ) {}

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

        $paymentData = $mercadoPagoService->getPaymentStatus($unit, $this->mercadoPagoPaymentId);
        $mercadoPagoService->applyPaymentStatus($payment, $order, $paymentData);
    }
}
