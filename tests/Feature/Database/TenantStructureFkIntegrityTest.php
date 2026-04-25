<?php

use App\Models\CatalogClass;
use App\Models\CatalogSubclass;
use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (DB::getDriverName() === 'sqlite') {
        $this->markTestSkipped('FK composta de hardening estrutural validada em MySQL/PostgreSQL.');
    }
});

test('database blocks order using user from another tenant', function () {
    $orgA = Organization::create(['name' => 'Org Struct A', 'slug' => 'org-struct-a-order', 'active' => true]);
    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz Struct A',
        'slug' => 'matriz-struct-a-order',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create(['name' => 'Org Struct B', 'slug' => 'org-struct-b-order', 'active' => true]);
    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz Struct B',
        'slug' => 'matriz-struct-b-order',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $userB = User::factory()->create([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
    ]);

    expect(fn() => DB::table('orders')->insert([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'user_id' => $userB->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 15,
        'payment_status' => 'pending',
        'customer_name' => 'Cliente Struct',
        'customer_email' => 'struct@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('database blocks address using user from another tenant', function () {
    $orgA = Organization::create(['name' => 'Org Struct A2', 'slug' => 'org-struct-a-address', 'active' => true]);
    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz Struct A2',
        'slug' => 'matriz-struct-a-address',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create(['name' => 'Org Struct B2', 'slug' => 'org-struct-b-address', 'active' => true]);
    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz Struct B2',
        'slug' => 'matriz-struct-b-address',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $userB = User::factory()->create([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
    ]);

    expect(fn() => DB::table('addresses')->insert([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'user_id' => $userB->id,
        'logradouro' => 'Rua Cruzada',
        'numero' => '123',
        'complemento' => null,
        'bairro' => 'Centro',
        'cidade' => 'Cidade',
        'estado' => 'SP',
        'cep' => '01000-000',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('database blocks product using catalog subclass from another tenant', function () {
    $orgA = Organization::create(['name' => 'Org Struct A3', 'slug' => 'org-struct-a-product', 'active' => true]);
    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz Struct A3',
        'slug' => 'matriz-struct-a-product',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create(['name' => 'Org Struct B3', 'slug' => 'org-struct-b-product', 'active' => true]);
    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz Struct B3',
        'slug' => 'matriz-struct-b-product',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $classA = CatalogClass::create([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'name' => 'Classe A',
        'slug' => 'classe-a-struct',
        'active' => true,
    ]);

    $classB = CatalogClass::create([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'name' => 'Classe B',
        'slug' => 'classe-b-struct',
        'active' => true,
    ]);

    $subclassB = CatalogSubclass::create([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'catalog_class_id' => $classB->id,
        'name' => 'Subclasse B',
        'slug' => 'subclasse-b-struct',
        'active' => true,
    ]);

    expect(fn() => DB::table('products')->insert([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'catalog_class_id' => $classA->id,
        'catalog_subclass_id' => $subclassB->id,
        'name' => 'Produto Cruzado',
        'slug' => 'produto-cruzado-struct',
        'description' => 'produto com subclasse cruzada',
        'price' => 30,
        'stock' => 5,
        'active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
