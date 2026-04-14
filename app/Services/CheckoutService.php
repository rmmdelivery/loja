<?php

namespace App\Services;

use App\Domain\Orders\OrderDomain;
use App\Domain\Pricing\PricingModuleContract;
use App\Domain\Pricing\PricingRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CheckoutService
{
    public function __construct(
        private readonly OrderDomain           $domain,
        private readonly PricingModuleContract $pricing,
    ) {
    }

    /**
     * @param array{items?: array<int, array{id:int,qty:int,price:float}>, subtotal?: float|int} $cart
     * @param array{name?: ?string, email?: ?string, phone?: ?string, delivery_address_id?: ?int, delivery_snapshot?: ?array<string,mixed>} $customer
     */
    public function createOrderFromCart(TenantContext $tenantContext, ?User $user, array $cart, array $customer = []): Order
    {
        if ($user !== null) {
            $this->assertTenantUser($tenantContext, $user);
        }

        $cartItems = $cart['items'] ?? [];

        if ($cartItems === [] || !is_array($cartItems)) {
            throw new InvalidArgumentException('Carrinho vazio.');
        }

        $pricingItems = array_values(array_map(fn (array $item): array => [
            'id'         => (int) $item['id'],
            'qty'        => max(1, (int) ($item['qty'] ?? 1)),
            'unit_price' => (float) ($item['price'] ?? 0),
        ], $cartItems));

        $snapshot = $this->pricing->quote(new PricingRequest($pricingItems));

        return DB::transaction(function () use ($user, $snapshot, $customer, $tenantContext): Order {
            $order = Order::create([
                'organization_id' => $tenantContext->organizationId(),
                'unit_id'         => $tenantContext->unitId(),
                'user_id'         => $user?->id,
                'status'          => 'pending',
                'total'           => $snapshot->total,
                'customer_name'   => $customer['name'] ?? $user?->name,
                'customer_email'  => $customer['email'] ?? $user?->email,
                'customer_phone'  => $customer['phone'] ?? null,
                'delivery_address_id' => $customer['delivery_address_id'] ?? null,
                'delivery_snapshot' => $customer['delivery_snapshot'] ?? null,
                'pix_txid'        => 'LJ' . Str::upper(Str::random(10)),
            ]);

            foreach ($snapshot->lines as $line) {
                OrderItem::create([
                    'organization_id' => $tenantContext->organizationId(),
                    'unit_id'         => $tenantContext->unitId(),
                    'order_id'        => $order->id,
                    'product_id'      => $line['id'],
                    'quantity'        => $line['qty'],
                    'unit_price'      => $line['unit_price'],
                    'total'           => $line['line_total'],
                ]);
            }

            return $order;
        });
    }

    private function assertTenantUser(TenantContext $tenantContext, User $user): void
    {
        $tenantUserId = $tenantContext->userId();
        if ($tenantUserId === null || $tenantUserId !== (int) $user->id) {
            throw new AuthorizationException('TenantContext invalido para o usuario autenticado.');
        }
    }
}
