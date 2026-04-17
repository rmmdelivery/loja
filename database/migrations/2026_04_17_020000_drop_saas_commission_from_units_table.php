<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            if (Schema::hasColumn('units', 'saas_commission_percentage')) {
                $table->dropColumn('saas_commission_percentage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            if (! Schema::hasColumn('units', 'saas_commission_percentage')) {
                $table->decimal('saas_commission_percentage', 5, 2)->nullable()->after('mercado_pago_connected_at');
            }
        });
    }
};