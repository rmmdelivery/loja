<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            if (! Schema::hasColumn('organizations', 'mercado_pago_access_token')) {
                $table->text('mercado_pago_access_token')->nullable()->after('active');
            }

            if (! Schema::hasColumn('organizations', 'mercado_pago_user_id')) {
                $table->unsignedBigInteger('mercado_pago_user_id')->nullable()->after('mercado_pago_access_token');
            }

            if (! Schema::hasColumn('organizations', 'mercado_pago_connected_at')) {
                $table->timestamp('mercado_pago_connected_at')->nullable()->after('mercado_pago_user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('organizations', 'mercado_pago_connected_at') ? 'mercado_pago_connected_at' : null,
                Schema::hasColumn('organizations', 'mercado_pago_user_id') ? 'mercado_pago_user_id' : null,
                Schema::hasColumn('organizations', 'mercado_pago_access_token') ? 'mercado_pago_access_token' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
