<?php

use App\Domain\Orders\OrderDomain;
use App\Domain\Pricing\PricingModuleContract;
use App\Domain\Pricing\PricingRequest;
use App\Domain\Pricing\PricingSnapshot;
use App\Models\Address;
use App\Models\Organization;
use App\Models\Unit;
use App\Services\CheckoutService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;

it('blocks checkout when delivery address belongs to another tenant', function () {
    $orgA = Organization::create([
        'name' => 'Org Checkout A',
        'slug' => 'org-checkout-a',
        'active' => true,
    ]);

    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Unidade Checkout A',
        'slug' => 'unidade-checkout-a',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create([
        'name' => 'Org Checkout B',
        'slug' => 'org-checkout-b',
        'active' => true,
    ]);

    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Unidade Checkout B',
        'slug' => 'unidade-checkout-b',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $foreignAddress = Address::create([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'full_name' => 'Cliente Externo',
        'phone' => '(41) 99999-1111',
        'phone_digits' => '41999991111',
        'is_preferred' => true,
        'is_alternative' => false,
        'logradouro' => 'Rua Externa',
        'numero' => '200',
        'bairro' => 'Centro',
        'cidade' => 'Curitiba',
        'estado' => 'PR',
        'cep' => '80000-000',
    ]);

    $pricing = new class implements PricingModuleContract
    {
        public function quote(PricingRequest $request): PricingSnapshot
        {
            return new PricingSnapshot(
                lines: [[
                    'id' => 0,
                    'qty' => 1,
                    'unit_price' => 25.0,
                    'line_total' => 25.0,
                ]],
                subtotal: 25.0,
                discount: 0.0,
                total: 25.0,
                keyId: 'test-key',
                signingSecret: 'test-secret',
            );
        }
    };

    $service = new CheckoutService(new OrderDomain(), $pricing);
    $tenantContext = new TenantContext($orgA->id, $unitA->id);

    expect(fn() => $service->createOrderFromCart(
        $tenantContext,
        null,
        [
            'items' => [[
                'id' => 1,
                'qty' => 1,
                'price' => 25.0,
                'type' => 'promotion_combo',
                'name' => 'Combo Teste',
                'size_label' => 'Grande',
            ]],
            'subtotal' => 25.0,
        ],
        [
            'name' => 'Cliente Teste',
            'phone' => '(41) 98888-0000',
            'delivery_address_id' => $foreignAddress->id,
        ]
    ))->toThrow(AuthorizationException::class);
});
