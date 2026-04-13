<?php

use App\Models\Organization;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\CustomerOrderService;
use App\Support\Tenancy\TenantContext;

it('creates and finds customer orders', function () {
    $service = app(CustomerOrderService::class);

    $org = Organization::create([
        'name' => 'Test Org',
        'slug' => 'test-org-' . now()->timestamp,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $user = User::factory()->create([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $tenantContext = new TenantContext($org->id, $unit->id, $user->id);
    $order = $service->createBasicOrder($tenantContext, 123.456);

    expect($order->status)->toBe('novo')
        ->and((float) $order->total)->toBe(123.46);

    $order->tracking_code = 'TRACK-001';
    $order->save();

    $found = $service->findByTrackingCode($tenantContext, 'TRACK-001');
    expect($found->id)->toBe($order->id);
});

it('loads order details with product relation', function () {
    $service = app(CustomerOrderService::class);

    $org = Organization::create([
        'name' => 'Test Org 2',
        'slug' => 'test-org-2-' . now()->timestamp,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $user = User::factory()->create([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $tenantContext = new TenantContext($org->id, $unit->id, $user->id);

    $product = Product::create([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
        'name' => 'Teclado',
        'slug' => 'teclado-abcde',
        'sku' => 'TEC-01',
        'description' => null,
        'price' => 150,
        'cost_price' => 80,
        'stock' => 7,
        'active' => true,
    ]);

    $order = Order::create([
        'user_id' => $user->id,
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
        'status' => 'paid',
        'fulfillment_status' => 'separacao',
        'total' => 150,
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
        'quantity' => 1,
        'unit_price' => 150,
        'total' => 150,
    ]);

    $loaded = $service->loadDetails($tenantContext, $order);

    expect($loaded->items->count())->toBe(1)
        ->and($loaded->items->first()->product?->id)->toBe($product->id);
});

it('blocks loading details for order outside tenant context', function () {
    $service = app(CustomerOrderService::class);

    $org = Organization::create([
        'name' => 'Test Org 3',
        'slug' => 'test-org-3-' . now()->timestamp,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $userA = User::factory()->create([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $userB = User::factory()->create([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $order = Order::create([
        'user_id' => $userA->id,
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 50,
    ]);

    $tenantContext = new TenantContext($org->id, $unit->id, $userB->id);

    expect(fn () => $service->loadDetails($tenantContext, $order))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);
});


