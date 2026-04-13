<?php

namespace App\Services;

use App\Domain\Orders\OrderDomain;
use App\Models\Order;
use App\Support\PixPayload;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private readonly OrderDomain $domain)
    {
    }

    /**
     * @return array{order: Order, payload: string}
     */
    public function buildPixData(TenantContext $tenantContext, Order $order): array
    {
        $this->assertTenantOrder($tenantContext, $order);

        if (!$this->domain->canRenderPix((string) $order->status)) {
            abort(404);
        }

        $txid = $order->pix_txid ?: ('LJ' . Str::upper(Str::random(10)));
        if (!$order->pix_txid) {
            $order->pix_txid = $txid;
        }

        $payload = (new PixPayload(
            pixKey: (string) Config::get('pix.key'),
            merchantName: (string) Config::get('pix.name', config('app.name', 'LOJINHA')),
            merchantCity: (string) Config::get('pix.city', 'SAO PAULO'),
            txid: $txid,
            amount: (float) $order->total,
            description: 'Pedido #' . $order->id
        ))->toString();

        if (!$order->pix_payload) {
            $order->pix_payload = $payload;
        }

        if ($order->isDirty(['pix_txid', 'pix_payload'])) {
            $order->save();
        }

        return [
            'order' => $order->fresh(['items']),
            'payload' => $order->pix_payload ?: $payload,
        ];
    }

    public function confirm(TenantContext $tenantContext, Order $order): void
    {
        $this->assertTenantOrder($tenantContext, $order);

        if (!$this->domain->canConfirmPayment((string) $order->status)) {
            return;
        }

        DB::transaction(function () use ($order): void {
            $order->update([
                'status' => 'paid',
                'fulfillment_status' => $this->domain->nextFulfillmentStatusOnPaid(),
            ]);

            $items = $order->items()->with('product')->get();
            foreach ($items as $item) {
                if (!$item->product) {
                    continue;
                }

                $newStock = max(0, (int) $item->product->stock - (int) $item->quantity);
                $item->product->update(['stock' => $newStock]);
            }
        });
    }

    private function assertTenantOrder(TenantContext $tenantContext, Order $order): void
    {
        $tenantUserId = $tenantContext->userId();
        if ($tenantUserId === null ||
            (int) $order->organization_id !== $tenantContext->organizationId() ||
            (int) $order->unit_id !== $tenantContext->unitId() ||
            (int) $order->user_id !== $tenantUserId) {
            throw new AuthorizationException('Pedido fora do tenant atual.');
        }
    }
}
