<?php

use App\Models\Organization;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Unit;
use function Pest\Laravel\get;

it('does not leak tenant catalog on the apex domain', function () {
    $organization = Organization::create([
        'name' => 'RO Pizzaria',
        'slug' => 'ro',
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'ro',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $product = Product::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizza Segura',
        'slug' => 'pizza-segura',
        'description' => 'Produto do tenant RO',
        'cost_price' => 20,
        'stock' => 10,
        'active' => true,
    ]);

    ProductSize::create([
        'product_id' => $product->id,
        'name' => 'Media',
        'slug' => 'media',
        'price' => 59.90,
        'sort_order' => 1,
        'active' => true,
    ]);

    $baseDomain = config('tenancy.domains.development', 'ebdsystems.lvh.me');

    get('http://ro.' . $baseDomain . '/')
        ->assertRedirect('/vitrine');

    get('http://ro.' . $baseDomain . '/vitrine')
        ->assertOk()
        ->assertSee('Pizza Segura');

    get('http://' . $baseDomain . '/')
        ->assertOk()
        ->assertDontSee('Pizza Segura');
});
