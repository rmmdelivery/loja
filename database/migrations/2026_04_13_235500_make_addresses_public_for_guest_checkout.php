<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            if (! Schema::hasColumn('addresses', 'full_name')) {
                $table->string('full_name', 255)->nullable()->after('unit_id');
            }

            if (! Schema::hasColumn('addresses', 'phone')) {
                $table->string('phone', 20)->nullable()->after('full_name');
            }

            if (! Schema::hasColumn('addresses', 'phone_digits')) {
                $table->string('phone_digits', 11)->nullable()->after('phone');
            }

            if (! Schema::hasColumn('addresses', 'is_preferred')) {
                $table->boolean('is_preferred')->default(true)->after('phone_digits');
            }

            if (! Schema::hasColumn('addresses', 'is_alternative')) {
                $table->boolean('is_alternative')->default(false)->after('is_preferred');
            }
        });

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE addresses MODIFY user_id BIGINT UNSIGNED NULL');
        }

        // Torna user_id não exclusivo para permitir múltiplos destinos por cliente.
        try {
            Schema::table('addresses', function (Blueprint $table) {
                $table->dropUnique('addresses_user_id_unique');
            });
        } catch (\Throwable $e) {
            // Índice pode já não existir em alguns ambientes.
        }

        Schema::table('addresses', function (Blueprint $table) {
            $table->index(['organization_id', 'unit_id', 'phone_digits', 'is_preferred'], 'addresses_tenant_phone_preferred_idx');
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            try {
                $table->dropIndex('addresses_tenant_phone_preferred_idx');
            } catch (\Throwable $e) {
                // Ignora se não existir.
            }

            if (Schema::hasColumn('addresses', 'is_alternative')) {
                $table->dropColumn('is_alternative');
            }

            if (Schema::hasColumn('addresses', 'is_preferred')) {
                $table->dropColumn('is_preferred');
            }

            if (Schema::hasColumn('addresses', 'phone_digits')) {
                $table->dropColumn('phone_digits');
            }

            if (Schema::hasColumn('addresses', 'phone')) {
                $table->dropColumn('phone');
            }

            if (Schema::hasColumn('addresses', 'full_name')) {
                $table->dropColumn('full_name');
            }
        });
    }
};
