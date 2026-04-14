<?php

use App\Models\Organization;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Support\Facades\Storage;
use function Pest\Laravel\get;

it('serves product image only within the matching tenant host', function () {
    Storage::fake('public');

    $organization = Organization::create([
        'name' => 'My Pizza',
        'slug' => 'mypizza',
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $otherOrganization = Organization::create([
        'name' => 'Outra Pizza',
        'slug' => 'outrapizza',
        'active' => true,
    ]);

    $otherUnit = Unit::create([
        'organization_id' => $otherOrganization->id,
        'name' => 'Filial',
        'slug' => 'filial',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $product = Product::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizza Teste',
        'slug' => 'pizza-teste',
        'description' => 'Teste',
        'price' => 50,
        'cost_price' => 20,
        'stock' => 10,
        'active' => true,
        'image_path' => 'organizations/1/units/1/products/pizza-teste.png',
    ]);

    Storage::disk('public')->put($product->image_path, 'fake-image-content');

    get('http://mypizza_matriz.ebdsystems.lvh.me/media/produtos/' . $product->id . '/imagem')
        ->assertOk();

    get('http://outrapizza_filial.ebdsystems.lvh.me/media/produtos/' . $product->id . '/imagem')
        ->assertNotFound();
});
