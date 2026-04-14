<?php

use App\Models\Beverage;
use App\Models\Organization;
use App\Models\Unit;
use Illuminate\Support\Facades\Storage;
use function Pest\Laravel\get;

it('serves beverage image only within the matching tenant host', function () {
    Storage::fake('public');

    $organization = Organization::create([
        'name' => 'Minha Pizza',
        'slug' => 'minhapizza',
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

    $beverage = Beverage::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'brand' => 'Coca-Cola',
        'name' => 'Coca Cola Zero 350ml',
        'price' => 9.90,
        'cost_price' => 4.00,
        'active' => true,
        'image_path' => 'organizations/1/units/1/beverages/coca-zero.png',
    ]);

    Storage::disk('public')->put($beverage->image_path, 'fake-beverage-image');

    get('http://minhapizza_matriz.edbsystem.lvh.me/media/bebidas/' . $beverage->id . '/imagem')
        ->assertOk();

    get('http://outrapizza_filial.edbsystem.lvh.me/media/bebidas/' . $beverage->id . '/imagem')
        ->assertNotFound();
});
