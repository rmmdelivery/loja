<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentService;
use App\Support\Tenancy\TenantContext;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly TenantContext $tenantContext
    )
    {
    }

    /**
     * Tela do pagamento via Pix
     */
    public function show(Order $order)
    {
        $this->authorize('view', $order);

        $data = $this->paymentService->buildPixData($this->tenantContext, $order);

        return view('checkout.pix', $data);
    }

    /**
     * SIMULA confirmação Pix: marca como 'paid' e baixa estoque.
     */
    public function confirm(Order $order)
    {
        $this->authorize('confirmPayment', $order);

        if ($order->status !== 'pending') {
            return redirect()
                ->route('pix.show', $order)
                ->with('status', 'Pagamento já processado.');
        }

        $this->paymentService->confirm($this->tenantContext, $order);

        return redirect()
            ->route('pix.show', $order)
            ->with('status', 'Pagamento confirmado! ✔');
    }
}
