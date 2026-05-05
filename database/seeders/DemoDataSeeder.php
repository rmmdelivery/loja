<?php

namespace Database\Seeders;

use App\Models\CatalogClass;
use App\Models\CatalogSubclass;
use App\Models\DeliveryZone;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\StoreAddress;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(OrganizationSeeder::class);

        $organization = Organization::query()->where('name', 'Loja Principal')->firstOrFail();
        $headquarters = $organization->headquarters();

        $manager = User::query()->updateOrCreate(
            ['email' => 'gerente@loja.test'],
            [
                'name' => 'Gerente Matriz',
                'password' => Hash::make('12345678'),
                'role' => User::ROLE_GERENTE,
                'is_owner' => false,
                'organization_id' => $organization->id,
                'unit_id' => $headquarters->id,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'cliente@loja.test'],
            [
                'name' => 'Cliente Demo',
                'password' => Hash::make('12345678'),
                'role' => User::ROLE_CLIENTE,
                'is_owner' => false,
                'organization_id' => $organization->id,
                'unit_id' => $headquarters->id,
                'email_verified_at' => now(),
            ]
        );

        if ($organization->owner_user_id === null) {
            $organization->forceFill(['owner_user_id' => $manager->id])->save();
        }

        $catalog = $this->seedCatalog($organization, $headquarters);
        $this->seedProducts($organization, $headquarters, $catalog);
        $this->seedDelivery($organization, $headquarters);
        $this->seedPlatformSettings($organization, $headquarters);
    }

    /**
     * @return array<string, \App\Models\CatalogSubclass>
     */
    private function seedCatalog(Organization $organization, Unit $unit): array
    {
        $pizzas = CatalogClass::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'unit_id' => $unit->id,
                'slug' => 'pizzas',
            ],
            [
                'name' => 'Pizzas',
                'is_system' => false,
                'active' => true,
            ]
        );

        $lanches = CatalogClass::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'unit_id' => $unit->id,
                'slug' => 'lanches',
            ],
            [
                'name' => 'Lanches',
                'is_system' => false,
                'active' => true,
            ]
        );

        return [
            'pizza_salgada' => CatalogSubclass::query()->updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'unit_id' => $unit->id,
                    'catalog_class_id' => $pizzas->id,
                    'slug' => 'pizzas-salgadas',
                ],
                [
                    'name' => 'Pizzas Salgadas',
                    'is_system' => false,
                    'active' => true,
                ]
            ),
            'pizza_doce' => CatalogSubclass::query()->updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'unit_id' => $unit->id,
                    'catalog_class_id' => $pizzas->id,
                    'slug' => 'pizzas-doces',
                ],
                [
                    'name' => 'Pizzas Doces',
                    'is_system' => false,
                    'active' => true,
                ]
            ),
            'lanches' => CatalogSubclass::query()->updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'unit_id' => $unit->id,
                    'catalog_class_id' => $lanches->id,
                    'slug' => 'hamburgueres',
                ],
                [
                    'name' => 'Hamburgueres',
                    'is_system' => false,
                    'active' => true,
                ]
            ),
        ];
    }

    /**
     * @param array<string, \App\Models\CatalogSubclass> $catalog
     */
    private function seedProducts(Organization $organization, Unit $unit, array $catalog): void
    {
        $items = [
            [
                'slug' => 'calabresa-demo',
                'name' => 'Pizza Calabresa',
                'description' => 'Mussarela, calabresa fatiada e cebola.',
                'catalog_class_id' => $catalog['pizza_salgada']->catalog_class_id,
                'catalog_subclass_id' => $catalog['pizza_salgada']->id,
                'sizes' => [
                    ['name' => 'Media', 'slug' => 'media', 'type' => 'pizza_salgada', 'slice_count' => 6, 'diameter_cm' => 30, 'flavors_allowed' => 2, 'price' => 49.90, 'sort_order' => 1],
                    ['name' => 'Grande', 'slug' => 'grande', 'type' => 'pizza_salgada', 'slice_count' => 8, 'diameter_cm' => 35, 'flavors_allowed' => 3, 'price' => 64.90, 'sort_order' => 2],
                ],
            ],
            [
                'slug' => 'brigadeiro-demo',
                'name' => 'Pizza Brigadeiro',
                'description' => 'Chocolate ao leite, granulado e leite condensado.',
                'catalog_class_id' => $catalog['pizza_doce']->catalog_class_id,
                'catalog_subclass_id' => $catalog['pizza_doce']->id,
                'sizes' => [
                    ['name' => 'Broto', 'slug' => 'broto', 'type' => 'pizza_doce', 'slice_count' => 4, 'diameter_cm' => 25, 'flavors_allowed' => 1, 'price' => 34.90, 'sort_order' => 1],
                    ['name' => 'Grande', 'slug' => 'grande', 'type' => 'pizza_doce', 'slice_count' => 8, 'diameter_cm' => 35, 'flavors_allowed' => 2, 'price' => 54.90, 'sort_order' => 2],
                ],
            ],
            [
                'slug' => 'x-salada-demo',
                'name' => 'X-Salada',
                'description' => 'Pao, hamburguer, queijo, alface e tomate.',
                'catalog_class_id' => $catalog['lanches']->catalog_class_id,
                'catalog_subclass_id' => $catalog['lanches']->id,
                'sizes' => [
                    ['name' => 'Unico', 'slug' => 'unico', 'type' => 'lanche', 'slice_count' => null, 'diameter_cm' => null, 'flavors_allowed' => null, 'price' => 24.90, 'sort_order' => 1],
                ],
            ],
        ];

        foreach ($items as $item) {
            $product = Product::query()->updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'unit_id' => $unit->id,
                    'slug' => $item['slug'],
                ],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'catalog_class_id' => $item['catalog_class_id'],
                    'catalog_subclass_id' => $item['catalog_subclass_id'],
                    'stock' => 100,
                    'active' => true,
                    'sku' => strtoupper($item['slug']),
                ]
            );

            foreach ($item['sizes'] as $size) {
                $product->sizes()->updateOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'unit_id' => $unit->id,
                        'product_id' => $product->id,
                        'slug' => $size['slug'],
                    ],
                    [
                        'name' => $size['name'],
                        'type' => $size['type'],
                        'slice_count' => $size['slice_count'],
                        'diameter_cm' => $size['diameter_cm'],
                        'flavors_allowed' => $size['flavors_allowed'],
                        'price' => $size['price'],
                        'sort_order' => $size['sort_order'],
                        'active' => true,
                    ]
                );
            }
        }
    }

    private function seedDelivery(Organization $organization, Unit $unit): void
    {
        StoreAddress::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'unit_id' => $unit->id,
            ],
            [
                'cep' => '81030-000',
                'logradouro' => 'Rua Exemplo',
                'numero' => '123',
                'bairro' => 'Xaxim',
                'cidade' => 'Curitiba',
                'estado' => 'PR',
                'latitude' => -25.5048482,
                'longitude' => -49.2929068,
            ]
        );

        $zones = [
            ['ordem' => 1, 'raio_km' => 3.00, 'valor' => 5.00],
            ['ordem' => 2, 'raio_km' => 5.00, 'valor' => 8.50],
        ];

        foreach ($zones as $zone) {
            DeliveryZone::query()->updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'unit_id' => $unit->id,
                    'ordem' => $zone['ordem'],
                ],
                [
                    'raio_km' => $zone['raio_km'],
                    'valor' => $zone['valor'],
                    'ativo' => true,
                ]
            );
        }
    }

    private function seedPlatformSettings(Organization $organization, Unit $unit): void
    {
        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) Config::get('tenancy.domains.production', 'ebdsystems.com')
            : (string) Config::get('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) Config::get('tenancy.schemes.production', 'https')
            : (string) Config::get('tenancy.schemes.development', 'http');
        $port = $isProduction
            ? (string) Config::get('tenancy.ports.production', '')
            : (string) Config::get('tenancy.ports.development', '');
        $portSuffix = $port !== '' ? ':' . ltrim($port, ':') : '';
        $fullDomain = "{$scheme}://{$unit->slug}.{$baseDomain}{$portSuffix}";

        PlatformSetting::setValue('mercado_pago.default_platform_commission_percentage', '3.00');
        PlatformSetting::setValue('demo.public_store_url', $fullDomain);
        PlatformSetting::setValue("service-hours.{$organization->id}.{$unit->id}", json_encode([
            'timezone' => 'America/Sao_Paulo',
            'enabled' => true,
        ], JSON_UNESCAPED_UNICODE));
    }
}
