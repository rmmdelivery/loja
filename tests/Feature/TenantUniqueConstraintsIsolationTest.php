<?php

use App\Models\Address;
use App\Models\Beverage;
use App\Models\Organization;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;

it('allows same product sku across different tenants', function () {
    $organizationA = Organization::create([
        'name' => 'Org A',
        'slug' => 'org-a',
        'active' => true,
    ]);

    $unitA = Unit::create([
        'organization_id' => $organizationA->id,
        'name' => 'Matriz A',
        'slug' => 'matriz-a',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $organizationB = Organization::create([
        'name' => 'Org B',
        'slug' => 'org-b',
        'active' => true,
    ]);

    $unitB = Unit::create([
        'organization_id' => $organizationB->id,
        'name' => 'Matriz B',
        'slug' => 'matriz-b',
        'is_headquarters' => true,
        'active' => true,
    ]);

    Product::create([
        'organization_id' => $organizationA->id,
        'unit_id' => $unitA->id,
        'name' => 'Produto A',
        'slug' => 'produto-a-abcde',
        'sku' => 'SKU-IGUAL-001',
        'description' => 'Produto do tenant A',
        'price' => 10,
        'stock' => 1,
        'active' => true,
    ]);

    Product::create([
        'organization_id' => $organizationB->id,
        'unit_id' => $unitB->id,
        'name' => 'Produto B',
        'slug' => 'produto-b-fghij',
        'sku' => 'SKU-IGUAL-001',
        'description' => 'Produto do tenant B',
        'price' => 12,
        'stock' => 1,
        'active' => true,
    ]);

    expect(Product::query()->where('sku', 'SKU-IGUAL-001')->count())->toBe(2);
});

it('allows same beverage sku across different tenants', function () {
    $organizationA = Organization::create([
        'name' => 'Org Bebida A',
        'slug' => 'org-bebida-a',
        'active' => true,
    ]);

    $unitA = Unit::create([
        'organization_id' => $organizationA->id,
        'name' => 'Filial A',
        'slug' => 'filial-a',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $organizationB = Organization::create([
        'name' => 'Org Bebida B',
        'slug' => 'org-bebida-b',
        'active' => true,
    ]);

    $unitB = Unit::create([
        'organization_id' => $organizationB->id,
        'name' => 'Filial B',
        'slug' => 'filial-b',
        'is_headquarters' => true,
        'active' => true,
    ]);

    Beverage::create([
        'organization_id' => $organizationA->id,
        'unit_id' => $unitA->id,
        'sku' => 'BEB-IGUAL-001',
        'brand' => 'Marca A',
        'name' => 'Sabor A',
        'price' => 9.9,
        'cost_price' => 4.5,
        'active' => true,
    ]);

    Beverage::create([
        'organization_id' => $organizationB->id,
        'unit_id' => $unitB->id,
        'sku' => 'BEB-IGUAL-001',
        'brand' => 'Marca B',
        'name' => 'Sabor B',
        'price' => 10.9,
        'cost_price' => 5.5,
        'active' => true,
    ]);

    expect(Beverage::query()->where('sku', 'BEB-IGUAL-001')->count())->toBe(2);
});

it('allows same customer phone across different tenants', function () {
    $organizationA = Organization::create([
        'name' => 'Org Endereco A',
        'slug' => 'org-endereco-a',
        'active' => true,
    ]);

    $unitA = Unit::create([
        'organization_id' => $organizationA->id,
        'name' => 'Endereco A',
        'slug' => 'endereco-a',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $organizationB = Organization::create([
        'name' => 'Org Endereco B',
        'slug' => 'org-endereco-b',
        'active' => true,
    ]);

    $unitB = Unit::create([
        'organization_id' => $organizationB->id,
        'name' => 'Endereco B',
        'slug' => 'endereco-b',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $userA = User::factory()->create([
        'organization_id' => $organizationA->id,
        'unit_id' => $unitA->id,
    ]);

    $userB = User::factory()->create([
        'organization_id' => $organizationB->id,
        'unit_id' => $unitB->id,
    ]);

    Address::create([
        'user_id' => $userA->id,
        'organization_id' => $organizationA->id,
        'unit_id' => $unitA->id,
        'full_name' => 'Cliente A',
        'phone' => '(11) 98888-7777',
        'phone_digits' => '11988887777',
        'is_preferred' => true,
        'is_alternative' => false,
        'logradouro' => 'Rua A',
        'numero' => '100',
        'bairro' => 'Centro',
        'cidade' => 'Sao Paulo',
        'estado' => 'SP',
        'cep' => '01000-000',
    ]);

    Address::create([
        'user_id' => $userB->id,
        'organization_id' => $organizationB->id,
        'unit_id' => $unitB->id,
        'full_name' => 'Cliente B',
        'phone' => '(11) 98888-7777',
        'phone_digits' => '11988887777',
        'is_preferred' => true,
        'is_alternative' => false,
        'logradouro' => 'Rua B',
        'numero' => '200',
        'bairro' => 'Centro',
        'cidade' => 'Campinas',
        'estado' => 'SP',
        'cep' => '13000-000',
    ]);

    expect(Address::query()->where('phone_digits', '11988887777')->count())->toBe(2);
});
