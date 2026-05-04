<?php

use App\Models\MercadoPagoAccount;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use App\Services\MercadoPagoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createSettlementTenant(string $slug, string $receivingMode): array
{
    $organization = Organization::create([
        'name'   => 'Org ' . strtoupper($slug),
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id'  => $organization->id,
        'name'             => 'Matriz',
        'slug'             => 'matriz-' . $slug,
        'is_headquarters'  => true,
        'active'           => true,
        'saas_upsell_steps' => 0,
        'trial_starts_at'  => now()->subDays(60),
        'trial_ends_at'    => now()->subDays(30),
    ]);

    if ($receivingMode === MercadoPagoAccount::MODE_ORGANIZATION) {
        MercadoPagoAccount::create([
            'organization_id' => $organization->id,
            'unit_id'         => null,
            'receiving_mode'  => MercadoPagoAccount::MODE_ORGANIZATION,
            'access_token'    => 'ORG_TOKEN',
            'mp_user_id'      => '1001',
            'connected_at'    => now(),
        ]);
    } else {
        MercadoPagoAccount::create([
            'organization_id' => $organization->id,
            'unit_id'         => null,
            'receiving_mode'  => MercadoPagoAccount::MODE_UNIT,
        ]);
        MercadoPagoAccount::create([
            'organization_id' => null,
            'unit_id'         => $unit->id,
            'receiving_mode'  => MercadoPagoAccount::MODE_UNIT,
            'access_token'    => 'UNIT_TOKEN',
            'mp_user_id'      => '2002',
            'connected_at'    => now(),
        ]);
    }

    $user = User::factory()->create([
        'organization_id' => $organization->id,
        'unit_id'         => $unit->id,
    ]);

    $order = Order::create([
        'organization_id'    => $organization->id,
        'unit_id'            => $unit->id,
        'user_id'            => $user->id,
        'status'             => 'pending',
        'fulfillment_status' => 'aguardando',
        'total'              => 100,
        'payment_status'     => 'pending',
        'customer_name'      => 'Cliente Teste',
        'customer_email'     => 'cliente@example.com',
    ]);

    return [$organization, $unit, $order];
}

test('create pix payment retains saas fee and routes payout to organization when organization retains billing', function () {
    Config::set('mercado-pago.allow_environment_fallback', false);

    Http::fake([
        'https://api.mercadopago.com/v1/payments' => Http::response([
            'id' => 'pay_org_1',
            'status' => 'pending',
            'transaction_amount' => 100,
            'application_fee' => 10,
            'point_of_interaction' => ['transaction_data' => ['qr_code' => 'abc']],
        ], 201),
    ]);

    [$organization, $unit, $order] = createSettlementTenant('org-retains', MercadoPagoAccount::MODE_ORGANIZATION);

    app(MercadoPagoService::class)->createPixPayment($unit, $order);

    Http::assertSent(function ($request) {
        return $request->hasHeader('Authorization', 'Bearer ORG_TOKEN')
            && $request['application_fee'] === 3.0
            && $request['metadata']['payout_recipient_type'] === 'organization';
    });

    $payment = Payment::query()->firstOrFail();

    expect($payment->platform_fee)->toBe(10.0)
        ->and($payment->payout_recipient_type)->toBe('organization')
        ->and($payment->payout_recipient_id)->toBe($organization->id)
        ->and($payment->payout_recipient_name)->toBe($organization->name);
});

test('create pix payment retains saas fee and routes payout to unit when each branch uses own account', function () {
    Config::set('mercado-pago.allow_environment_fallback', false);

    Http::fake([
        'https://api.mercadopago.com/v1/payments' => Http::response([
            'id' => 'pay_unit_1',
            'status' => 'pending',
            'transaction_amount' => 100,
            'application_fee' => 10,
            'point_of_interaction' => ['transaction_data' => ['qr_code' => 'abc']],
        ], 201),
    ]);

    [, $unit, $order] = createSettlementTenant('unit-retains', MercadoPagoAccount::MODE_UNIT);

    app(MercadoPagoService::class)->createPixPayment($unit, $order);

    Http::assertSent(function ($request) use ($unit) {
        return $request->hasHeader('Authorization', 'Bearer UNIT_TOKEN')
            && $request['application_fee'] === 3.0
            && $request['metadata']['payout_recipient_type'] === 'unit'
            && $request['metadata']['payout_recipient_id'] === (string) $unit->id;
    });

    $payment = Payment::query()->firstOrFail();

    expect($payment->payout_recipient_type)->toBe('unit')
        ->and($payment->payout_recipient_id)->toBe($unit->id)
        ->and($payment->seller_net_amount)->toBe(90.0);
});

test('seller account is required for checkout when environment fallback is disabled', function () {
    Config::set('mercado-pago.allow_environment_fallback', false);
    Config::set('mercado-pago.access_token', 'ENV_TOKEN');

    $organization = Organization::create([
        'name'   => 'Org Sem Conta',
        'active' => true,
    ]);

    MercadoPagoAccount::create([
        'organization_id' => $organization->id,
        'unit_id'         => null,
        'receiving_mode'  => MercadoPagoAccount::MODE_ORGANIZATION,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
    ]);

    expect(app(MercadoPagoService::class)->isConnected($unit))->toBeFalse();
});

test('approved payment stores mercado pago fee and seller net amount snapshot', function () {
    [$organization, $unit, $order] = createSettlementTenant('snapshot-approved', MercadoPagoAccount::MODE_ORGANIZATION);

    $payment = Payment::create([
        'order_id' => $order->id,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'mercado_pago_payment_id' => 'pay_approved_1',
        'payment_method' => 'pix',
        'status' => 'pending',
        'amount' => 100,
        'platform_fee' => 10,
    ]);

    app(MercadoPagoService::class)->applyPaymentStatus($payment, $order, [
        'id' => 'pay_approved_1',
        'status' => 'approved',
        'transaction_amount' => 100,
        'application_fee' => 10,
        'transaction_details' => [
            'total_paid_amount' => 100,
            'net_received_amount' => 86,
        ],
    ]);

    $payment->refresh();
    $order->refresh();

    expect($payment->mercado_pago_fee)->toBe(4.0)
        ->and($payment->seller_net_amount)->toBe(86.0)
        ->and($order->status)->toBe('paid')
        ->and($order->payment_status)->toBe('approved');
});

test('create pix payment retries without notification url when mercado pago rejects insecure callback', function () {
    Config::set('mercado-pago.allow_environment_fallback', false);
    Config::set('mercado-pago.webhook_url', 'https://app.ebdsystems.com/webhooks/mercado-pago');

    Http::fake([
        'https://api.mercadopago.com/v1/payments' => Http::sequence()
            ->push([
                'message' => 'http is unavailable for request create_ti',
                'error' => 'internal_server_error',
                'status' => 500,
            ], 500)
            ->push([
                'id' => 'pay_retry_1',
                'status' => 'pending',
                'transaction_amount' => 100,
                'application_fee' => 10,
                'point_of_interaction' => ['transaction_data' => ['qr_code' => 'abc']],
            ], 201),
    ]);

    [, $unit, $order] = createSettlementTenant('retry-without-webhook', MercadoPagoAccount::MODE_UNIT);

    app(MercadoPagoService::class)->createPixPayment($unit, $order);

    Http::assertSentCount(2);

    $requests = Http::recorded();

    expect($requests[0][0]['notification_url'])->toBe('https://app.ebdsystems.com/webhooks/mercado-pago')
        ->and(isset($requests[1][0]['notification_url']))->toBeFalse();
});
