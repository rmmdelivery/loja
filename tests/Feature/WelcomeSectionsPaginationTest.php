<?php

use App\Models\CatalogClass;
use App\Models\CatalogSubclass;
use App\Models\Organization;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Unit;

it('returns paginated welcome sections scoped to the current tenant', function () {
    /** @var \Tests\TestCase $this */
    $organization = Organization::create([
        'name' => 'Pizza Alfa',
        'slug' => 'pizza-alfa',
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Centro',
        'slug' => 'pizza-alfa',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $otherOrganization = Organization::create([
        'name' => 'Pizza Beta',
        'slug' => 'pizza-beta',
        'active' => true,
    ]);

    $otherUnit = Unit::create([
        'organization_id' => $otherOrganization->id,
        'name' => 'Filial',
        'slug' => 'pizza-beta',
        'is_headquarters' => true,
        'active' => true,
    ]);

    foreach (['Tradicionais', 'Especiais', 'Doces', 'Veganas', 'Premium'] as $index => $name) {
        $class = CatalogClass::create([
            'organization_id' => $organization->id,
            'unit_id' => $unit->id,
            'name' => $name,
            'slug' => 'classe-' . ($index + 1),
            'sort_order' => $index + 1,
            'active' => true,
        ]);

        $subclass = CatalogSubclass::create([
            'organization_id' => $organization->id,
            'unit_id' => $unit->id,
            'catalog_class_id' => $class->id,
            'name' => $name . ' Sub',
            'slug' => 'sub-' . ($index + 1),
            'sort_order' => 1,
            'active' => true,
        ]);

        $product = Product::create([
            'organization_id' => $organization->id,
            'unit_id' => $unit->id,
            'catalog_class_id' => $class->id,
            'catalog_subclass_id' => $subclass->id,
            'name' => 'Pizza ' . $name,
            'slug' => 'pizza-' . ($index + 1),
            'description' => 'Produto ' . $name,
            'price' => 0,
            'active' => true,
        ]);

        ProductSize::create([
            'product_id' => $product->id,
            'name' => 'Media',
            'slug' => 'media-' . ($index + 1),
            'price' => 39.90 + $index,
            'sort_order' => 1,
            'active' => true,
        ]);
    }

    $otherClass = CatalogClass::create([
        'organization_id' => $otherOrganization->id,
        'unit_id' => $otherUnit->id,
        'name' => 'Outra Classe',
        'slug' => 'outra-classe',
        'sort_order' => 1,
        'active' => true,
    ]);

    $otherSubclass = CatalogSubclass::create([
        'organization_id' => $otherOrganization->id,
        'unit_id' => $otherUnit->id,
        'catalog_class_id' => $otherClass->id,
        'name' => 'Outra Sub',
        'slug' => 'outra-sub',
        'sort_order' => 1,
        'active' => true,
    ]);

    $otherProduct = Product::create([
        'organization_id' => $otherOrganization->id,
        'unit_id' => $otherUnit->id,
        'catalog_class_id' => $otherClass->id,
        'catalog_subclass_id' => $otherSubclass->id,
        'name' => 'Pizza Vazamento',
        'slug' => 'pizza-vazamento',
        'description' => 'Nao pode aparecer',
        'price' => 49.90,
        'active' => true,
    ]);

    ProductSize::create([
        'product_id' => $otherProduct->id,
        'name' => 'Grande',
        'slug' => 'grande-beta',
        'price' => 49.90,
        'sort_order' => 1,
        'active' => true,
    ]);

    $response = $this->getJson('http://pizza-alfa.ebdsystems.lvh.me:8000/vitrine/feed-sections?offset=4&limit=4');

    $response
        ->assertOk()
        ->assertJsonPath('nextOffset', 5)
        ->assertJsonPath('hasMore', false);

    expect((string) $response->json('html'))
        ->toContain('Pizza Premium')
        ->not->toContain('Pizza Vazamento');
});
