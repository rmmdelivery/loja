<?php

use App\Models\MercadoPagoAccount;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use App\Services\MercadoPagoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createMercadoPagoTenantOrder(string $slug): array
{
    $organization = Organization::create([
        'name'   => 'Org ' . strtoupper($slug),
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name'            => 'Matriz',
        'slug'            => 'matriz-' . $slug,
        'is_headquarters' => true,
        'active'          => true,
    ]);

    MercadoPagoAccount::create([
        'organization_id' => $organization->id,
        'unit_id'         => null,
        'receiving_mode'  => MercadoPagoAccount::MODE_ORGANIZATION,
        'access_token'    => 'ORG_TOKEN_' . $slug,
        'mp_user_id'      => '1001',
        'connected_at'    => now(),
    ]);

    $user = User::factory()->create([
        'organization_id' => $organization->id,
        'unit_id'         => $unit->id,
    ]);

    $order = Order::create([
        'organization_id'  => $organization->id,
        'unit_id'          => $unit->id,
        'user_id'          => $user->id,
        'status'           => 'pending',
        'fulfillment_status' => 'aguardando',
        'total'            => 80,
        'payment_status'   => 'pending',
        'customer_name'    => 'Cliente Teste',
        'customer_email'   => 'cliente@example.com',
    ]);

    return [$organization, $unit, $order];
}

test('create pix payment blocks mismatched order and unit tenant', function () {
    [, $unitA, $orderA] = createMercadoPagoTenantOrder('tenant-a');
    [, $unitB] = createMercadoPagoTenantOrder('tenant-b');

    expect(fn() => app(MercadoPagoService::class)->createPixPayment($unitB, $orderA))
        ->toThrow(\DomainException::class, 'Integridade de tenant violada');
});

test('apply payment status blocks mismatched payment and order tenant', function () {
    [$orgA, $unitA, $orderA] = createMercadoPagoTenantOrder('tenant-pay-a');
    [$orgB, $unitB, $orderB] = createMercadoPagoTenantOrder('tenant-pay-b');

    $payment = Payment::create([
        'order_id' => $orderB->id,
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'mercado_pago_payment_id' => 'pay-integrity-001',
        'payment_method' => 'pix',
        'status' => 'pending',
        'amount' => 80,
        'platform_fee' => 0,
    ]);

    expect(fn() => app(MercadoPagoService::class)->applyPaymentStatus($payment, $orderA, [
        'id' => 'pay-integrity-001',
        'status' => 'approved',
        'transaction_amount' => 80,
    ]))->toThrow(\DomainException::class, 'Integridade financeira violada');

    $payment->refresh();
    $orderA->refresh();
    $orderB->refresh();

    expect($payment->status)->toBe('pending')
        ->and($orderA->status)->toBe('pending')
        ->and($orderA->payment_status)->toBe('pending')
        ->and($orderB->status)->toBe('pending')
        ->and($orderB->payment_status)->toBe('pending');
});
