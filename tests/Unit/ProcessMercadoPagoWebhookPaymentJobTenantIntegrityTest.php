<?php

use App\Jobs\ProcessMercadoPagoWebhookPaymentJob;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use App\Services\MercadoPagoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('webhook job stops processing when payment order and unit tenant mismatch', function () {
    $organizationA = Organization::create([
        'name' => 'Tenant A',
        'slug' => 'tenant-a-job',
        'active' => true,
    ]);

    $unitA = Unit::create([
        'organization_id' => $organizationA->id,
        'name' => 'Matriz A',
        'slug' => 'matriz-a-job',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $organizationB = Organization::create([
        'name' => 'Tenant B',
        'slug' => 'tenant-b-job',
        'active' => true,
    ]);

    $unitB = Unit::create([
        'organization_id' => $organizationB->id,
        'name' => 'Matriz B',
        'slug' => 'matriz-b-job',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $userA = User::factory()->create([
        'organization_id' => $organizationA->id,
        'unit_id' => $unitA->id,
    ]);

    $orderA = Order::create([
        'organization_id' => $organizationA->id,
        'unit_id' => $unitA->id,
        'user_id' => $userA->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 99,
        'payment_status' => 'pending',
        'customer_name' => 'Cliente',
        'customer_email' => 'cliente@example.com',
    ]);

    Payment::create([
        'order_id' => $orderA->id,
        'organization_id' => $organizationB->id,
        'unit_id' => $unitB->id,
        'mercado_pago_payment_id' => 'mp-job-tenant-mismatch',
        'payment_method' => 'pix',
        'status' => 'pending',
        'amount' => 99,
        'platform_fee' => 0,
    ]);

    $service = \Mockery::mock(MercadoPagoService::class);
    $service->shouldNotReceive('getPaymentStatus');
    $service->shouldNotReceive('applyPaymentStatus');

    $job = new ProcessMercadoPagoWebhookPaymentJob('mp-job-tenant-mismatch');
    $job->handle($service);

    expect(true)->toBeTrue();
});
