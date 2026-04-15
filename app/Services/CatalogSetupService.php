<?php

namespace App\Services;

use App\Models\CatalogClass;
use App\Models\CatalogSubclass;

class CatalogSetupService
{
    public function ensureDefaults(int $organizationId, int $unitId): void
    {
        $defaults = [
            ['name' => 'Bebidas', 'slug' => 'bebidas', 'sort_order' => 10],
            ['name' => 'Lanches', 'slug' => 'lanches', 'sort_order' => 20],
            ['name' => 'Porções', 'slug' => 'porcoes', 'sort_order' => 30],
            ['name' => 'Massas', 'slug' => 'massas', 'sort_order' => 40],
            ['name' => 'Pizzas', 'slug' => 'pizzas', 'sort_order' => 50],
            ['name' => 'Outros', 'slug' => 'outros', 'sort_order' => 60],
        ];

        foreach ($defaults as $default) {
            CatalogClass::query()->updateOrCreate(
                [
                    'organization_id' => $organizationId,
                    'unit_id' => $unitId,
                    'slug' => $default['slug'],
                ],
                [
                    'name' => $default['name'],
                    'sort_order' => $default['sort_order'],
                    'is_system' => true,
                    'active' => true,
                ]
            );
        }

        $pizzaClass = CatalogClass::query()
            ->tenant($organizationId, $unitId)
            ->where('slug', 'pizzas')
            ->first();

        if (! $pizzaClass) {
            return;
        }

        $pizzaSubclasses = [
            ['name' => 'Tradicional', 'slug' => 'tradicional', 'sort_order' => 10],
            ['name' => 'Especial', 'slug' => 'especial', 'sort_order' => 20],
        ];

        foreach ($pizzaSubclasses as $subclass) {
            CatalogSubclass::query()->updateOrCreate(
                [
                    'organization_id' => $organizationId,
                    'unit_id' => $unitId,
                    'catalog_class_id' => $pizzaClass->id,
                    'slug' => $subclass['slug'],
                ],
                [
                    'name' => $subclass['name'],
                    'sort_order' => $subclass['sort_order'],
                    'is_system' => true,
                    'active' => true,
                ]
            );
        }
    }
}
