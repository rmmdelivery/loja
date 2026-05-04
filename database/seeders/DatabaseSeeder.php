<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Em ambiente de testes: dados mínimos para os testes rodarem.
        // Em local/dev: importa dados reais do backup.sql se o arquivo existir.
        if (app()->environment('testing')) {
            $this->seedTestingData();
        } elseif ($this->backupFileExists()) {
            $this->seedFromBackup();
        } else {
            $this->seedDemoData();
        }
    }

    private function seedTestingData(): void
    {
        $this->call(OrganizationSeeder::class);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $org  = \App\Models\Organization::where('slug', 'loja')->first();
        $unit = $org?->headquarters();

        if ($org && $unit) {
            $user->update([
                'organization_id' => $org->id,
                'unit_id'         => $unit->id,
            ]);
        }
    }

    private function seedDemoData(): void
    {
        $this->call(OrganizationSeeder::class);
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

    private function backupFileExists(): bool
    {
        return file_exists(base_path('backup.sql'));
    }
}
