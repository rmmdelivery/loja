<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            // Remove FK para liberar alteração de índice em user_id.
            $hasFk = DB::selectOne("SELECT COUNT(*) AS c FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'addresses' AND COLUMN_NAME = 'user_id' AND REFERENCED_TABLE_NAME = 'users'");
            if ($hasFk && (int) $hasFk->c > 0) {
                DB::statement('ALTER TABLE addresses DROP FOREIGN KEY addresses_user_id_foreign');
            }

            // Remove unicidade de user_id para permitir múltiplos endereços por cliente.
            $hasUnique = DB::selectOne("SELECT COUNT(*) AS c FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'addresses' AND INDEX_NAME = 'addresses_user_id_unique'");

            if ($hasUnique && (int) $hasUnique->c > 0) {
                DB::statement('ALTER TABLE addresses DROP INDEX addresses_user_id_unique');
            }

            // Garante user_id opcional para fluxo público sem login.
            DB::statement('ALTER TABLE addresses MODIFY user_id BIGINT UNSIGNED NULL');

            // Recria FK aceitando null no usuário.
            DB::statement('ALTER TABLE addresses ADD CONSTRAINT addresses_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE');
        }

        Schema::table('addresses', function (Blueprint $table) {
            $table->index('user_id', 'addresses_user_id_index');
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $hasFk = DB::selectOne("SELECT COUNT(*) AS c FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'addresses' AND COLUMN_NAME = 'user_id' AND REFERENCED_TABLE_NAME = 'users'");
            if ($hasFk && (int) $hasFk->c > 0) {
                DB::statement('ALTER TABLE addresses DROP FOREIGN KEY addresses_user_id_foreign');
            }
        }

        Schema::table('addresses', function (Blueprint $table) {
            try {
                $table->dropIndex('addresses_user_id_index');
            } catch (\Throwable $e) {
                // ignora
            }
        });

        if ($driver === 'mysql') {
            DB::table('addresses')->whereNull('user_id')->delete();

            DB::statement("DELETE a1 FROM addresses a1 INNER JOIN addresses a2 ON a1.user_id = a2.user_id AND a1.id > a2.id WHERE a1.user_id IS NOT NULL");

            $hasUnique = DB::selectOne("SELECT COUNT(*) AS c FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'addresses' AND INDEX_NAME = 'addresses_user_id_unique'");
            if ($hasUnique && (int) $hasUnique->c === 0) {
                DB::statement('ALTER TABLE addresses ADD UNIQUE INDEX addresses_user_id_unique (user_id)');
            }

            DB::statement('ALTER TABLE addresses MODIFY user_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE addresses ADD CONSTRAINT addresses_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE');
        }
    }
};
