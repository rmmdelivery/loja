<?php

use App\Models\Organization;
use App\Models\Order;
use App\Models\Unit;
use App\Models\User;
use App\Services\ManagerOrderService;

it('updates order using domain fulfillment rules', function () {
    $service = app(ManagerOrderService::class);

    $organization = Organization::create([
        'name' => 'Org Pedidos',
        'slug' => 'org-pedidos',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $user = User::factory()->create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    $order = Order::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 99.99,
        'customer_name' => 'Cliente Teste',
        'customer_email' => 'cliente@example.com',
    ]);

    $service->update($order, [
        'status' => 'paid',
        'tracking_code' => 'TRK-123',
    ], $organization->id, $unit->id);

    $order->refresh();

    expect($order->status)->toBe('pending')
        ->and($order->fulfillment_status)->toBe('aguardando')
        ->and($order->tracking_code)->toBe('TRK-123');
});

it('lists orders with status filter', function () {
    $service = app(ManagerOrderService::class);

    $organization = Organization::create([
        'name' => 'Org Pedidos 2',
        'slug' => 'org-pedidos-2',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $user = User::factory()->create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);

    Order::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 10,
    ]);

    Order::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'status' => 'paid',
        'fulfillment_status' => 'separacao',
        'total' => 20,
    ]);

    $result = $service->list(['status' => 'paid'], $organization->id, $unit->id);

    expect($result->total())->toBe(1)
        ->and($result->items()[0]->status)->toBe('paid');
});
