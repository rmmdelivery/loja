<?php

namespace Database\Seeders;

use App\Models\MercadoPagoAccount;
use App\Models\Organization;
use App\Models\SaasSetting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::query()->firstOrCreate(
            ['name' => 'Loja Principal'],
            ['active' => true]
        );

        $headquarters = Unit::query()->firstOrCreate(
            ['organization_id' => $org->id, 'slug' => 'minhafuturaloja'],
            [
                'name' => 'Matriz',
                'is_headquarters' => true,
                'active' => true,
                'slug_customized' => false,
                'trial_starts_at' => now(),
                'trial_ends_at' => now()->addDays(Organization::TRIAL_PERIOD_DAYS),
                'saas_upsell_steps' => 0,
            ]
        );

        $owner = User::query()->firstOrCreate(
            ['email' => 'admin@loja.test'],
            [
                'name' => 'Administrador Loja',
                'password' => Hash::make('12345678'),
                'role' => User::ROLE_ADM,
                'is_owner' => true,
                'organization_id' => $org->id,
                'unit_id' => $headquarters->id,
                'email_verified_at' => now(),
            ]
        );

        $org->forceFill(['owner_user_id' => $owner->id])->save();

        SaasSetting::query()->updateOrCreate(
            ['organization_id' => $org->id, 'unit_id' => null],
            ['commission_percentage' => 3.0]
        );

        MercadoPagoAccount::query()->updateOrCreate(
            ['organization_id' => $org->id, 'unit_id' => null],
            ['receiving_mode' => MercadoPagoAccount::MODE_ORGANIZATION]
        );

        SaasSetting::query()->updateOrCreate(
            ['organization_id' => $org->id, 'unit_id' => $headquarters->id],
            ['commission_percentage' => 0]
        );
    }
}
