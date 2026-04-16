<?php

use App\Models\Beverage;
use App\Models\DailyPromotion;
use App\Models\Organization;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;

it('calculates the promotion reference price from the selected product and beverage', function () {
    /** @var \Tests\TestCase $this */
    $organization = Organization::create([
        'name' => 'Pizza Center',
        'slug' => 'pizza-center',
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $user = User::factory()->create([
        'role' => User::ROLE_ADM,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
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

    $response = $this->actingAs($user)->put('http://pizza-center_matriz.edbsystem.lvh.me:8000/adm/catalogo/promocao-do-dia', [
        'title' => 'Promocao do dia',
        'description' => 'Combo principal',
        'combo_price' => '39.90',
        'combo_compare_price' => '999.99',
        'active' => '1',
        'product_id' => (string) $product->id,
        'beverage_id' => (string) $beverage->id,
    ]);

    $response
        ->assertRedirect()
        ->assertSessionHas('success');

    $promotion = DailyPromotion::query()->firstOrFail();

    expect((float) $promotion->combo_price)->toBe(39.90)
        ->and((float) $promotion->combo_compare_price)->toBe(50.90)
        ->and($promotion->products()->pluck('products.id')->all())->toBe([$product->id])
        ->and($promotion->beverages()->pluck('beverages.id')->all())->toBe([$beverage->id]);
});