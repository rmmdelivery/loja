<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        // Criar organização raiz (matriz)
        $org = Organization::firstOrCreate(
            ['slug' => 'loja'],
            [
                'name' => 'Loja Principal',
                'active' => true,
                'performed_by_user_id' => null,
            ]
        );

        // Criar unit headquarters
        Unit::firstOrCreate(
            ['organization_id' => $org->id, 'slug' => 'matriz'],
            [
                'name' => 'Matriz',
                'is_headquarters' => true,
                'active' => true,
                'performed_by_user_id' => null,
            ]
        );

        // Criar units de exemplo (filiais)
        $filiais = [
            ['slug' => 'xaxim', 'name' => 'Filial Xaxim'],
            ['slug' => 'centro', 'name' => 'Filial Centro'],
        ];

        foreach ($filiais as $filial) {
            Unit::firstOrCreate(
                ['organization_id' => $org->id, 'slug' => $filial['slug']],
                [
                    'name' => $filial['name'],
                    'is_headquarters' => false,
                    'active' => true,
                    'performed_by_user_id' => null,
                ]
            );
        }
    }
}
