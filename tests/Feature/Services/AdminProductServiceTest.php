<?php

use App\Models\Organization;
use App\Models\CatalogClass;
use App\Models\CatalogSubclass;
use App\Models\Product;
use App\Models\ProductAdditional;
use App\Models\ProductSize;
use App\Models\Unit;
use App\Services\AdminProductService;

it('creates product with generated slug and active normalization', function () {
    $service = app(AdminProductService::class);

    $organization = Organization::create([
        'name' => 'Org Produtos',
        'slug' => 'org-produtos',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $product = $service->create([
        'name' => 'Notebook X',
        'sku' => 'NB-X-01',
        'description' => 'Produto de teste',
        'price' => 5500.90,
        'cost_price' => 3000.10,
        'stock' => 5,
        'active' => 1,
        'image_url' => 'https://example.com/notebook.png',
    ], null, $organization->id, $unit->id);

    expect($product->slug)->not->toBe('')
        ->and($product->active)->toBeTrue();
});

it('updates and deletes product', function () {
    $service = app(AdminProductService::class);

    $organization = Organization::create([
        'name' => 'Org Produtos 2',
        'slug' => 'org-produtos-2',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $product = Product::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Mouse',
        'slug' => 'mouse-abcde',
        'sku' => 'MOU-01',
        'description' => null,
        'price' => 50,
        'cost_price' => 20,
        'stock' => 12,
        'active' => true,
    ]);

    $service->update($product, [
        'name' => 'Mouse Gamer',
        'active' => false,
    ], null, $organization->id, $unit->id);

    expect($product->fresh()->name)->toBe('Mouse Gamer')
        ->and($product->fresh()->active)->toBeFalse();

    $service->delete($product->fresh(), $organization->id, $unit->id);

    expect(Product::query()->count())->toBe(0);
});

it('persists additionals by catalog class during product creation', function () {
    $service = app(AdminProductService::class);

    $organization = Organization::create([
        'name' => 'Org Adicionais',
        'slug' => 'org-adicionais',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Centro',
        'slug' => 'centro',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $catalogClass = CatalogClass::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizza',
        'slug' => 'pizza',
        'sort_order' => 10,
        'active' => true,
        'is_system' => false,
    ]);

    $service->create(
        [
            'organization_id' => $organization->id,
            'unit_id' => $unit->id,
            'catalog_class_id' => $catalogClass->id,
            'name' => 'Calabresa',
            'sku' => 'PIZ-01',
            'description' => 'Pizza de teste',
            'price' => 49.90,
            'cost_price' => 20.00,
            'active' => 1,
        ],
        null,
        $organization->id,
        $unit->id,
        [],
        [
            (string) $catalogClass->id => [
                ['name' => 'Borda', 'price' => '12.50'],
                ['name' => 'Queijo extra', 'price' => '8.00'],
            ],
        ],
        [$catalogClass->id],
    );

    expect(ProductAdditional::query()->count())->toBe(2)
        ->and(ProductAdditional::query()->orderBy('sort_order')->pluck('name')->all())->toBe(['Borda', 'Queijo extra']);
});

it('persists additionals by catalog subclass when provided', function () {
    $service = app(AdminProductService::class);

    $organization = Organization::create([
        'name' => 'Org Adicionais Subclasse',
        'slug' => 'org-adicionais-subclasse',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Centro',
        'slug' => 'centro-subclasse',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $catalogClass = CatalogClass::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizza Especial',
        'slug' => 'pizza-especial',
        'sort_order' => 10,
        'active' => true,
        'is_system' => false,
    ]);

    $catalogSubclass = CatalogSubclass::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'catalog_class_id' => $catalogClass->id,
        'name' => 'Tradicionais',
        'slug' => 'tradicionais',
        'sort_order' => 10,
        'active' => true,
        'is_system' => false,
    ]);

    $service->storeAdditionals(
        [
            (string) $catalogSubclass->id => [
                ['name' => 'Cheddar', 'price' => '6.50'],
                ['name' => 'Catupiry', 'price' => '7.00'],
            ],
        ],
        [$catalogSubclass->id],
        $organization->id,
        $unit->id,
    );

    expect(ProductAdditional::query()->count())->toBe(2)
        ->and(ProductAdditional::query()->whereNull('catalog_subclass_id')->count())->toBe(0)
        ->and(ProductAdditional::query()->distinct()->pluck('catalog_subclass_id')->all())->toBe([$catalogSubclass->id]);
});

it('persists dynamic pizza sizes with configuration metadata', function () {
    $service = app(AdminProductService::class);

    $organization = Organization::create([
        'name' => 'Org Pizzas',
        'slug' => 'org-pizzas',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Centro',
        'slug' => 'centro',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $catalogClass = CatalogClass::create([
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
        'name' => 'Pizzas',
        'slug' => 'pizzas',
        'sort_order' => 10,
        'active' => true,
        'is_system' => false,
    ]);

    $product = $service->create(
        [
            'catalog_class_id' => $catalogClass->id,
            'name' => 'Moda da Casa',
            'sku' => 'PIZ-DYN-01',
            'description' => 'Pizza com tamanhos dinamicos',
            'price' => 49.90,
            'cost_price' => 21.00,
            'active' => 1,
        ],
        null,
        $organization->id,
        $unit->id,
        [
            [
                'name' => 'Pequena',
                'slice_count' => 4,
                'diameter_cm' => 25.0,
                'flavors_allowed' => 2,
                'price' => 35.90,
            ],
            [
                'name' => 'Grande',
                'slice_count' => 8,
                'diameter_cm' => 35.0,
                'flavors_allowed' => 3,
                'price' => 59.90,
            ],
        ],
    );

    $sizes = ProductSize::query()
        ->where('product_id', $product->id)
        ->orderBy('sort_order')
        ->get();

    expect($sizes)->toHaveCount(2)
        ->and($sizes[0]->name)->toBe('Pequena')
        ->and($sizes[0]->slice_count)->toBe(4)
        ->and((float) $sizes[0]->diameter_cm)->toBe(25.0)
        ->and($sizes[0]->flavors_allowed)->toBe(2)
        ->and((float) $sizes[0]->price)->toBe(35.9)
        ->and($sizes[1]->name)->toBe('Grande')
        ->and($sizes[1]->slug)->toBe('grande');
});
