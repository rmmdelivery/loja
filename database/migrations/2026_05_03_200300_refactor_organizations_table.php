<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Adicionar owner_user_id (nullable primeiro para migrar dados)
        Schema::table('organizations', function (Blueprint $table): void {
            $table->unsignedBigInteger('owner_user_id')->nullable()->after('name');
        });

        // 2. Popular owner_user_id com o primeiro usuário gestor de cada organização
        DB::statement("
            UPDATE organizations o
            SET o.owner_user_id = (
                SELECT MIN(id) FROM users
                WHERE organization_id = o.id
                AND role IN ('gerente', 'adm', 'desenvolvedor')
            )
        ");

        // 3. Migrar dados de trial de organizations → units (apenas HQ)
        DB::statement("
            UPDATE units u
            INNER JOIN organizations o ON u.organization_id = o.id AND u.is_headquarters = 1
            SET
                u.trial_starts_at  = o.trial_starts_at,
                u.trial_ends_at    = o.trial_ends_at,
                u.trial_revoked_at = o.trial_revoked_at,
                u.trial_revoked_reason = o.trial_revoked_reason,
                u.saas_upsell_steps    = COALESCE(o.saas_upsell_steps, 0)
            WHERE o.trial_starts_at IS NOT NULL
               OR o.trial_ends_at IS NOT NULL
        ");

        // 4. Migrar credenciais MP de organizations → mercado_pago_accounts
        DB::statement("
            INSERT INTO mercado_pago_accounts
                (organization_id, unit_id, access_token, mp_user_id, receiving_mode, connected_at, created_at, updated_at)
            SELECT
                id,
                NULL,
                mercado_pago_access_token,
                CAST(mercado_pago_user_id AS CHAR),
                COALESCE(mercado_pago_receiving_mode, 'organization_retains'),
                mercado_pago_connected_at,
                NOW(),
                NOW()
            FROM organizations
        ");

        // 5. Migrar credenciais MP de units → mercado_pago_accounts
        DB::statement("
            INSERT INTO mercado_pago_accounts
                (organization_id, unit_id, access_token, mp_user_id, receiving_mode, connected_at, created_at, updated_at)
            SELECT
                organization_id,
                id,
                mercado_pago_access_token,
                CAST(mercado_pago_user_id AS CHAR),
                'unit_own_account',
                mercado_pago_connected_at,
                NOW(),
                NOW()
            FROM units
            WHERE mercado_pago_access_token IS NOT NULL
        ");

        // 6. Migrar commission de organizations → saas_settings
        DB::statement("
            INSERT INTO saas_settings
                (organization_id, unit_id, commission_percentage, created_at, updated_at)
            SELECT id, NULL, COALESCE(saas_commission_percentage, 0), NOW(), NOW()
            FROM organizations
        ");

        // 7. Adicionar FK de owner_user_id
        Schema::table('organizations', function (Blueprint $table): void {
            $table->foreign('owner_user_id')->references('id')->on('users')->nullOnDelete();
        });

        // 8. Remover índice único do slug antes de dropar a coluna
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropIndex(['slug']);
        });

        // 9. Remover colunas movidas de organizations
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn([
                'slug',
                'slug_released_at',
                'performed_by_user_id',
                'mercado_pago_receiving_mode',
                'mercado_pago_access_token',
                'mercado_pago_user_id',
                'mercado_pago_connected_at',
                'saas_commission_percentage',
                'saas_upsell_steps',
                'trial_starts_at',
                'trial_ends_at',
                'trial_revoked_at',
                'trial_revoked_reason',
            ]);
        });

        // 10. Remover colunas MP de units
        Schema::table('units', function (Blueprint $table): void {
            $table->dropColumn([
                'performed_by_user_id',
                'mercado_pago_access_token',
                'mercado_pago_user_id',
                'mercado_pago_connected_at',
            ]);
        });
    }

    public function down(): void
    {
        // Restaurar colunas em organizations
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('slug')->unique()->nullable();
            $table->timestamp('slug_released_at')->nullable();
            $table->unsignedBigInteger('performed_by_user_id')->nullable();
            $table->string('mercado_pago_receiving_mode')->default('organization_retains');
            $table->text('mercado_pago_access_token')->nullable();
            $table->unsignedBigInteger('mercado_pago_user_id')->nullable();
            $table->timestamp('mercado_pago_connected_at')->nullable();
            $table->decimal('saas_commission_percentage', 5, 2)->nullable();
            $table->unsignedTinyInteger('saas_upsell_steps')->default(0);
            $table->timestamp('trial_starts_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('trial_revoked_at')->nullable();
            $table->string('trial_revoked_reason', 120)->nullable();
        });

        Schema::table('organizations', function (Blueprint $table): void {
            if (Schema::hasColumn('organizations', 'owner_user_id')) {
                $table->dropForeign(['owner_user_id']);
                $table->dropColumn('owner_user_id');
            }
        });

        // Restaurar colunas MP em units
        Schema::table('units', function (Blueprint $table): void {
            $table->unsignedBigInteger('performed_by_user_id')->nullable();
            $table->text('mercado_pago_access_token')->nullable();
            $table->unsignedBigInteger('mercado_pago_user_id')->nullable();
            $table->timestamp('mercado_pago_connected_at')->nullable();
        });

        Schema::dropIfExists('saas_settings');
        Schema::dropIfExists('mercado_pago_accounts');
    }
};
