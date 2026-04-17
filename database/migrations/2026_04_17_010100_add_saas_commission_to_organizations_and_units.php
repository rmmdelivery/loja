<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            if (! Schema::hasColumn('organizations', 'saas_commission_percentage')) {
                $table->decimal('saas_commission_percentage', 5, 2)->nullable()->after('mercado_pago_connected_at');
            }
        });

        Schema::table('units', function (Blueprint $table) {
            if (! Schema::hasColumn('units', 'saas_commission_percentage')) {
                $table->decimal('saas_commission_percentage', 5, 2)->nullable()->after('mercado_pago_connected_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            if (Schema::hasColumn('organizations', 'saas_commission_percentage')) {
                $table->dropColumn('saas_commission_percentage');
            }
        });

        Schema::table('units', function (Blueprint $table) {
            if (Schema::hasColumn('units', 'saas_commission_percentage')) {
                $table->dropColumn('saas_commission_percentage');
            }
        });
    }
};