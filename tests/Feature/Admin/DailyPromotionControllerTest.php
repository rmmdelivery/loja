<?php

use App\Models\Beverage;
use App\Models\DailyPromotion;
use App\Models\Organization;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Unit;
use App\Models\User;

function createDailyPromotionTenant(string $slug = 'pizza-center'): array
{
    $organization = Organization::create([
        'name' => 'Pizza Center',
        'slug' => $slug,
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => $slug,
        'is_headquarters' => true,
        'active' => true,
    ]);

    $user = User::factory()->create([
        'role' => User::ROLE_ADM,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);

    return [$organization, $unit, $user];
}

it('uses product base price as reference when no product_price rows exist', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit, $user] = createDailyPromotionTenant('pizza-center');
    /** @var User $user */

    $product = Product::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizza Calabresa',
        'slug' => 'pizza-calabresa',
        'description' => 'Pizza grande',
        'price' => 42.50,
        'cost_price' => 15.00,
        'active' => true,
    ]);

    $beverage = Beverage::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'brand' => 'Coca-Cola',
        'name' => 'Zero 350ml',
        'price' => 8.40,
        'cost_price' => 3.10,
        'active' => true,
    ]);

    $response = $this->actingAs($user)->put('http://pizza-center.ebdsystems.lvh.me:8000/adm/catalogo/promocao-do-dia', [
        'title' => 'Promocao do dia',
        'description' => 'Combo principal',
        'combo_price' => '39.90',
        'active' => '1',
        'product_id' => (string) $product->id,
        'beverage_id' => (string) $beverage->id,
    ]);

    $response->assertRedirect()->assertSessionHas('success');

    $promotion = DailyPromotion::query()->firstOrFail();

    // Sem registros em product_price: usa product.price (42.50) + beverage.price (8.40) = 50.90
    expect((float) $promotion->combo_price)->toBe(39.90)
        ->and((float) $promotion->combo_compare_price)->toBe(50.90)
        ->and($promotion->products()->pluck('products.id')->all())->toBe([$product->id])
        ->and($promotion->beverages()->pluck('beverages.id')->all())->toBe([$beverage->id]);
});

it('uses the highest product_price row as reference price', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit, $user] = createDailyPromotionTenant('pizza-max');
    /** @var User $user */

    $product = Product::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizza Frango',
        'slug' => 'pizza-frango',
        'price' => 42.50,
        'cost_price' => 15.00,
        'active' => true,
    ]);

    ProductSize::create(['product_id' => $product->id, 'name' => 'Pequena', 'slug' => 'pequena', 'price' => 38.00, 'sort_order' => 1, 'active' => true]);
    ProductSize::create(['product_id' => $product->id, 'name' => 'Media',   'slug' => 'media',   'price' => 52.00, 'sort_order' => 2, 'active' => true]);
    ProductSize::create(['product_id' => $product->id, 'name' => 'Grande',  'slug' => 'grande',  'price' => 69.90, 'sort_order' => 3, 'active' => true]);

    $beverage = Beverage::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'brand' => 'Coca-Cola',
        'name' => 'Lata 350ml',
        'price' => 6.00,
        'cost_price' => 2.50,
        'active' => true,
    ]);

    $response = $this->actingAs($user)->put('http://pizza-max.ebdsystems.lvh.me:8000/adm/catalogo/promocao-do-dia', [
        'title' => 'Combo Frango',
        'combo_price' => '55.00',
        'active' => '1',
        'product_id' => (string) $product->id,
        'beverage_id' => (string) $beverage->id,
    ]);

    $response->assertRedirect()->assertSessionHas('success');

    $promotion = DailyPromotion::query()->firstOrFail();

    // Maior preço ativo em product_price: 69.90 + beverage: 6.00 = 75.90
    expect((float) $promotion->combo_compare_price)->toBe(75.90);
});

it('ignores inactive product_price rows when calculating reference price', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit, $user] = createDailyPromotionTenant('pizza-inactive');
    /** @var User $user */

    $product = Product::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizza Mussarela',
        'slug' => 'pizza-mussarela',
        'price' => 40.00,
        'cost_price' => 14.00,
        'active' => true,
    ]);

    // Ativo: 58.00 | Inativo com preço maior: 120.00 — não deve ser considerado
    ProductSize::create(['product_id' => $product->id, 'name' => 'Familia', 'slug' => 'familia', 'price' => 58.00,  'sort_order' => 1, 'active' => true]);
    ProductSize::create(['product_id' => $product->id, 'name' => 'Mega',    'slug' => 'mega',    'price' => 120.00, 'sort_order' => 2, 'active' => false]);

    $beverage = Beverage::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'brand' => 'Suco',
        'name' => 'Uva 300ml',
        'price' => 7.00,
        'cost_price' => 2.00,
        'active' => true,
    ]);

    $response = $this->actingAs($user)->put('http://pizza-inactive.ebdsystems.lvh.me:8000/adm/catalogo/promocao-do-dia', [
        'title' => 'Combo Mussarela',
        'combo_price' => '50.00',
        'active' => '1',
        'product_id' => (string) $product->id,
        'beverage_id' => (string) $beverage->id,
    ]);

    $response->assertRedirect()->assertSessionHas('success');

    $promotion = DailyPromotion::query()->firstOrFail();

    // Apenas ativo: 58.00 + 7.00 = 65.00
    expect((float) $promotion->combo_compare_price)->toBe(65.00);
});

it('uses the selected product_price slug as exact reference price', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit, $user] = createDailyPromotionTenant('pizza-slug');
    /** @var User $user */

    $product = Product::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizza Portuguesa',
        'slug' => 'pizza-portuguesa',
        'price' => 45.00,
        'cost_price' => 15.00,
        'active' => true,
    ]);

    ProductSize::create(['product_id' => $product->id, 'name' => 'Media', 'slug' => 'media', 'price' => 54.00, 'sort_order' => 1, 'active' => true]);
    ProductSize::create(['product_id' => $product->id, 'name' => 'Grande', 'slug' => 'grande', 'price' => 68.00, 'sort_order' => 2, 'active' => true]);

    $beverage = Beverage::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'brand' => 'Fanta',
        'name' => 'Laranja 350ml',
        'price' => 7.50,
        'cost_price' => 2.00,
        'active' => true,
    ]);

    $response = $this->actingAs($user)->put('http://pizza-slug.ebdsystems.lvh.me:8000/adm/catalogo/promocao-do-dia', [
        'title' => 'Combo Portuguesa',
        'combo_price' => '49.90',
        'active' => '1',
        'product_id' => (string) $product->id,
        'product_price_slug' => 'media',
        'beverage_id' => (string) $beverage->id,
    ]);

    $response->assertRedirect()->assertSessionHas('success');

    $promotion = DailyPromotion::query()->firstOrFail();

    expect((float) $promotion->combo_compare_price)->toBe(61.50);
});
