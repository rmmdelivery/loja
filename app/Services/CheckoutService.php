<?php

namespace App\Services;

use App\Domain\Orders\OrderDomain;
use App\Domain\Pricing\PricingModuleContract;
use App\Domain\Pricing\PricingRequest;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CheckoutService
{
    public function __construct(
        private readonly OrderDomain           $domain,
        private readonly PricingModuleContract $pricing,
    ) {}

    /**
     * @param array{items?: array<int, array{id:int,qty:int,price:float}>, subtotal?: float|int} $cart
     * @param array{name?: ?string, email?: ?string, phone?: ?string, delivery_address_id?: ?int, delivery_snapshot?: ?array<string,mixed>, delivery_quote?: ?array<string,mixed>} $customer
     */
    public function createOrderFromCart(TenantContext $tenantContext, ?User $user, array $cart, array $customer = []): Order
    {
        if ($user !== null) {
            $this->assertTenantUser($tenantContext, $user);
        }

        $deliveryAddressId = isset($customer['delivery_address_id']) && $customer['delivery_address_id'] !== null
            ? (int) $customer['delivery_address_id']
            : null;

        if ($deliveryAddressId !== null) {
            $this->assertDeliveryAddressBelongsToTenant($tenantContext, $deliveryAddressId);
        }

        $cartItems = $cart['items'] ?? [];

        if ($cartItems === [] || !is_array($cartItems)) {
            throw new InvalidArgumentException('Carrinho vazio.');
        }

        $cartItemsIndexed = array_values($cartItems);

        $pricingItems = array_map(fn(array $item): array => [
            'id'         => isset($item['product_id']) && $item['product_id'] > 0
                ? (int) $item['product_id']
                : (int) $item['id'],
            'qty'        => max(1, (int) ($item['qty'] ?? 1)),
            'unit_price' => (float) ($item['price'] ?? 0),
        ], $cartItemsIndexed);

        $snapshot = $this->pricing->quote(new PricingRequest($pricingItems));
        $deliveryQuote = is_array($customer['delivery_quote'] ?? null) ? $customer['delivery_quote'] : [];
        $deliveryFee = round(max(0.0, (float) ($deliveryQuote['fee'] ?? 0)), 2);
        $total = round($snapshot->total + $deliveryFee, 2);
        $deliverySnapshot = is_array($customer['delivery_snapshot'] ?? null)
            ? array_merge($customer['delivery_snapshot'], [
                'delivery_fee' => $deliveryFee,
                'distance_km' => isset($deliveryQuote['distance_km']) ? round((float) $deliveryQuote['distance_km'], 2) : null,
                'zone_radius_km' => isset($deliveryQuote['zone_radius_km']) ? round((float) $deliveryQuote['zone_radius_km'], 2) : null,
                'cart_subtotal' => round($snapshot->subtotal, 2),
                'order_total' => $total,
            ])
            : null;

        return DB::transaction(function () use ($user, $snapshot, $tenantContext, $total, $deliverySnapshot, $cartItemsIndexed, $deliveryAddressId, $customer): Order {
            $order = Order::create([
                'organization_id' => $tenantContext->organizationId(),
                'unit_id'         => $tenantContext->unitId(),
                'user_id'         => $user?->id,
                'status'          => 'pending',
                'payment_status'  => 'pending',
                'total'           => $total,
                'customer_name'   => $customer['name'] ?? $user?->name,
                'customer_email'  => $customer['email'] ?? $user?->email,
                'customer_phone'  => $customer['phone'] ?? null,
                'delivery_address_id' => $deliveryAddressId,
                'delivery_snapshot' => $deliverySnapshot,
            ]);

            foreach ($snapshot->lines as $idx => $line) {
                $cartItem = $cartItemsIndexed[$idx] ?? [];
                $itemType = (string) ($cartItem['type'] ?? 'product');
                $sizeLabel = null;

                if ($itemType === 'configured_product') {
                    $parts = array_filter([
                        trim((string) ($cartItem['size_name'] ?? '')),
                        trim((string) ($cartItem['additional_name'] ?? '')),
                    ]);
                    $sizeLabel = implode(' • ', $parts) ?: null;
                } elseif ($itemType === 'pizza_builder') {
                    $sizeLabel = trim((string) ($cartItem['summary'] ?? '')) ?: null;
                } elseif ($itemType === 'promotion_combo') {
                    $sizeLabel = trim((string) ($cartItem['size_label'] ?? '')) ?: null;
                }

                $isBeverage = $itemType === 'beverage';
                $isCombo    = $itemType === 'promotion_combo';
                $isPizzaBuilder = $itemType === 'pizza_builder';

                $productId = (!$isBeverage && !$isCombo && !$isPizzaBuilder && isset($line['id']) && is_numeric($line['id']) && (int) $line['id'] > 0)
                    ? (int) $line['id']
                    : null;

                $beverageId = ($isBeverage && isset($line['id']) && is_numeric($line['id']) && (int) $line['id'] > 0)
                    ? (int) $line['id']
                    : null;

                OrderItem::create([
                    'organization_id' => $tenantContext->organizationId(),
                    'unit_id'         => $tenantContext->unitId(),
                    'order_id'        => $order->id,
                    'product_id'      => $productId,
                    'beverage_id'     => $beverageId,
                    'item_name'       => (string) ($cartItem['name'] ?? ''),
                    'item_type'       => $itemType,
                    'size_label'      => $sizeLabel,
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

    private function assertDeliveryAddressBelongsToTenant(TenantContext $tenantContext, int $deliveryAddressId): void
    {
        $exists = Address::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->whereKey($deliveryAddressId)
            ->exists();

        if (! $exists) {
            throw new AuthorizationException('Endereco de entrega fora do tenant atual.');
        }
    }
}
