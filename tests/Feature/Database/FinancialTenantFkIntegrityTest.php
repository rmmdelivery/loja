<?php

use App\Models\Beverage;
use App\Models\DailyPromotion;
use App\Models\Organization;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (DB::getDriverName() === 'sqlite') {
        $this->markTestSkipped('FK composta de hardening financeiro e de tenant validada em MySQL/PostgreSQL.');
    }
});

test('database blocks payment using order from another tenant', function () {
    $orgA = Organization::create(['name' => 'Org A', 'slug' => 'org-a-fk-pay', 'active' => true]);
    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz A',
        'slug' => 'matriz-a-fk-pay',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create(['name' => 'Org B', 'slug' => 'org-b-fk-pay', 'active' => true]);
    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz B',
        'slug' => 'matriz-b-fk-pay',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $userA = User::factory()->create([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
    ]);

    $orderA = DB::table('orders')->insertGetId([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'user_id' => $userA->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 10,
        'payment_status' => 'pending',
        'customer_name' => 'Cliente A',
        'customer_email' => 'a@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn() => DB::table('payments')->insert([
        'order_id' => $orderA,
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'mercado_pago_payment_id' => 'mp-db-hardening-001',
        'payment_method' => 'pix',
        'status' => 'pending',
        'amount' => 10,
        'platform_fee' => 0,
        'mercado_pago_fee' => 0,
        'seller_net_amount' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('database blocks promotion pivot linking product from another tenant', function () {
    $orgA = Organization::create(['name' => 'Org A2', 'slug' => 'org-a-fk-promo', 'active' => true]);
    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz A2',
        'slug' => 'matriz-a-fk-promo',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create(['name' => 'Org B2', 'slug' => 'org-b-fk-promo', 'active' => true]);
    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz B2',
        'slug' => 'matriz-b-fk-promo',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $promotionA = DailyPromotion::create([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'promotion_date' => now()->toDateString(),
        'title' => 'Promo A',
        'active' => true,
    ]);

    $productB = Product::create([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'name' => 'Produto B',
        'slug' => 'produto-b-fk-promo',
        'description' => 'produto tenant b',
        'price' => 12,
        'cost_price' => 5,
        'stock' => 1,
        'active' => true,
    ]);

    expect(fn() => DB::table('daily_promotion_product')->insert([
        'daily_promotion_id' => $promotionA->id,
        'product_id' => $productB->id,
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('database blocks order item using product from another tenant', function () {
    $orgA = Organization::create(['name' => 'Org A3', 'slug' => 'org-a-fk-item', 'active' => true]);
    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz A3',
        'slug' => 'matriz-a-fk-item',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create(['name' => 'Org B3', 'slug' => 'org-b-fk-item', 'active' => true]);
    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz B3',
        'slug' => 'matriz-b-fk-item',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $userA = User::factory()->create([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
    ]);

    $orderA = DB::table('orders')->insertGetId([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'user_id' => $userA->id,
        'status' => 'pending',
        'fulfillment_status' => 'aguardando',
        'total' => 20,
        'payment_status' => 'pending',
        'customer_name' => 'Cliente Item',
        'customer_email' => 'item@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $productB = Product::create([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'name' => 'Produto B3',
        'slug' => 'produto-b3-fk-item',
        'description' => 'produto tenant b3',
        'price' => 20,
        'cost_price' => 8,
        'stock' => 1,
        'active' => true,
    ]);

    expect(fn() => DB::table('order_items')->insert([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'order_id' => $orderA,
        'product_id' => $productB->id,
        'beverage_id' => null,
        'item_name' => 'Produto cruzado',
        'item_type' => 'product',
        'size_label' => null,
        'quantity' => 1,
        'unit_price' => 20,
        'total' => 20,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('database blocks promotion pivot linking beverage from another tenant', function () {
    $orgA = Organization::create(['name' => 'Org A4', 'slug' => 'org-a-fk-beb-promo', 'active' => true]);
    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz A4',
        'slug' => 'matriz-a-fk-beb-promo',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $orgB = Organization::create(['name' => 'Org B4', 'slug' => 'org-b-fk-beb-promo', 'active' => true]);
    $unitB = Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz B4',
        'slug' => 'matriz-b-fk-beb-promo',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $promotionA = DailyPromotion::create([
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'promotion_date' => now()->addDay()->toDateString(),
        'title' => 'Promo Bebida A',
        'active' => true,
    ]);

    $beverageB = Beverage::create([
        'organization_id' => $orgB->id,
        'unit_id' => $unitB->id,
        'sku' => 'BEB-B4',
        'brand' => 'Marca B4',
        'name' => 'Bebida B4',
        'volume_ml' => 350,
        'package_type' => 'lata',
        'description' => 'bebida tenant b4',
        'price' => 7,
        'cost_price' => 3,
        'active' => true,
    ]);

    expect(fn() => DB::table('daily_promotion_beverage')->insert([
        'daily_promotion_id' => $promotionA->id,
        'beverage_id' => $beverageB->id,
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
