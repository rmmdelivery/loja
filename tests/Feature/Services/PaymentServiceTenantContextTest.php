<?php

use App\Models\Order;
use App\Models\User;
use App\Services\PaymentService;
use App\Support\Tenancy\TenantContext;

it('blocks payment service access when order is outside tenant context', function () {
    $service = app(PaymentService::class);

    $owner = User::factory()->create();
    $other = User::factory()->create();

    $order = Order::create([
        'user_id' => $owner->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 10,
    ]);

    $tenantContext = new TenantContext($other->id, $other->id);

    expect(fn () => $service->buildPixData($tenantContext, $order))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);
});
