<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Criar organização e units
        $this->call(OrganizationSeeder::class);

        // User::factory(10)->create();

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Associar usuário à organização padrão e sua headquarters
        $org = \App\Models\Organization::where('slug', 'loja')->first();
        $unit = $org->headquarters();

        if ($org && $unit) {
            $user->update([
                'organization_id' => $org->id,
                'unit_id' => $unit->id,
            ]);
        }
    }
}
