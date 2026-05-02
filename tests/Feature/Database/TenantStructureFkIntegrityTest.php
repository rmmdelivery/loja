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

test('database blocks order using delivery address from another tenant', function () {
    $orgA = Organization::create(['name' => 'Org Struct A4', 'slug' => 'org-struct-a-order-address', 'active' => true]);
    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz Struct A4',
        'slug' => 'matriz-struct-a-order-address',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create(['name' => 'Org Struct B4', 'slug' => 'org-struct-b-order-address', 'active' => true]);
    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz Struct B4',
        'slug' => 'matriz-struct-b-order-address',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $addressB = DB::table('addresses')->insertGetId([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'logradouro' => 'Rua Tenant B',
        'numero' => '50',
        'complemento' => null,
        'bairro' => 'Centro',
        'cidade' => 'Cidade B',
        'estado' => 'PR',
        'cep' => '80000-000',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn() => DB::table('orders')->insert([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 20,
        'payment_status' => 'pending',
        'customer_name' => 'Cliente Struct 4',
        'customer_email' => 'struct4@example.com',
        'delivery_address_id' => $addressB,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('database blocks null tenant keys on hardened core tables', function () {
    $org = Organization::create(['name' => 'Org Struct Null', 'slug' => 'org-struct-null-tenant', 'active' => true]);
    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz Struct Null',
        'slug' => 'matriz-struct-null-tenant',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $user = User::factory()->create([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $product = DB::table('products')->insertGetId([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
        'name' => 'Produto Base',
        'slug' => 'produto-base-null-tenant',
        'sku' => 'NULL-TENANT-BASE',
        'description' => 'Base',
        'price' => 10,
        'cost_price' => 5,
        'stock' => 1,
        'active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $order = DB::table('orders')->insertGetId([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 15,
        'payment_status' => 'pending',
        'customer_name' => 'Cliente Base',
        'customer_email' => 'cliente-base@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn() => DB::table('users')->insert([
        'organization_id' => null,
        'unit_id' => $unit->id,
        'name' => 'Usuario Nulo',
        'email' => 'usuario-null@example.com',
        'password' => bcrypt('12345678'),
        'role' => 'cliente',
        'must_change_password' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn() => DB::table('addresses')->insert([
        'organization_id' => null,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'logradouro' => 'Rua Nula',
        'numero' => '1',
        'complemento' => null,
        'bairro' => 'Centro',
        'cidade' => 'Cidade',
        'estado' => 'PR',
        'cep' => '80000-001',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn() => DB::table('orders')->insert([
        'organization_id' => null,
        'unit_id' => $unit->id,
        'user_id' => $user->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 15,
        'payment_status' => 'pending',
        'customer_name' => 'Pedido Nulo',
        'customer_email' => 'pedido-null@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn() => DB::table('order_items')->insert([
        'organization_id' => null,
        'unit_id' => $unit->id,
        'order_id' => $order,
        'product_id' => $product,
        'quantity' => 1,
        'unit_price' => 10,
        'total' => 10,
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
