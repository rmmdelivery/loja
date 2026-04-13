<?php

namespace App\Services;

use App\Models\CatalogClass;
use App\Models\CatalogSubclass;

class CatalogSetupService
{
    public function ensureDefaults(int $organizationId, int $unitId): void
    {
        $defaults = [
            ['name' => 'Bebidas', 'slug' => 'bebidas'],
            ['name' => 'Lanches', 'slug' => 'lanches'],
            ['name' => 'Porções', 'slug' => 'porcoes'],
            ['name' => 'Massas', 'slug' => 'massas'],
            ['name' => 'Pizzas', 'slug' => 'pizzas'],
            ['name' => 'Outros', 'slug' => 'outros'],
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
            ['name' => 'Tradicional', 'slug' => 'tradicional'],
            ['name' => 'Especial', 'slug' => 'especial'],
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
                    'is_system' => true,
                    'active' => true,
                ]
            );
        }
    }
}
