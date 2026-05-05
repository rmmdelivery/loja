<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Em ambiente de testes: dados mínimos para os testes rodarem.
        if (app()->environment('testing')) {
            $this->seedTestingData();
        } elseif ($this->shouldSeedFromBackup()) {
            $this->seedFromBackup();
        } else {
            $this->seedDemoData();
        }
    }

    private function seedTestingData(): void
    {
        $this->call(OrganizationSeeder::class);

        $org  = \App\Models\Organization::query()->where('name', 'Loja Principal')->first();
        $unit = $org?->headquarters();

        if ($org && $unit) {
            User::query()->firstOrCreate(
                ['email' => 'test@example.com'],
                [
                    'name' => 'Test User',
                    'password' => Hash::make('password'),
                    'role' => User::ROLE_DESENVOLVEDOR,
                    'is_owner' => true,
                    'organization_id' => $org->id,
                    'unit_id' => $unit->id,
                    'email_verified_at' => now(),
                ]
            );
        }
    }

    private function seedDemoData(): void
    {
        $this->call(DemoDataSeeder::class);
    }

    private function seedFromBackup(): void
    {
        $this->command->info('Importando dados do backup.sql…');

        Artisan::call('db:seed-from-backup', [
            '--truncate'          => true,
            '--continue-on-error' => true,
            '--column-map-file'   => 'database/backup-column-map.json',
        ]);

        $this->command->line(Artisan::output());
    }

    private function shouldSeedFromBackup(): bool
    {
        return filter_var(env('DB_SEED_FROM_BACKUP', false), FILTER_VALIDATE_BOOL)
            && file_exists(base_path('backup.sql'));
    }
}
