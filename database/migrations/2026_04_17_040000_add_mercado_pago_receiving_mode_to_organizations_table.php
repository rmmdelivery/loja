<?php

use App\Models\Organization;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            if (! Schema::hasColumn('organizations', 'mercado_pago_receiving_mode')) {
                $table->string('mercado_pago_receiving_mode')
                    ->default(Organization::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION)
                    ->after('active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            if (Schema::hasColumn('organizations', 'mercado_pago_receiving_mode')) {
                $table->dropColumn('mercado_pago_receiving_mode');
            }
        });
    }
};