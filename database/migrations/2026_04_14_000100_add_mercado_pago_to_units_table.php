<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            if (!Schema::hasColumn('units', 'mercado_pago_access_token')) {
                $table->text('mercado_pago_access_token')->nullable()->after('active');
                $table->comment('Token OAuth do Mercado Pago para esta unidade');
            }
            if (!Schema::hasColumn('units', 'mercado_pago_user_id')) {
                $table->unsignedBigInteger('mercado_pago_user_id')->nullable();
                $table->comment('User ID da conta Mercado Pago conectada');
            }
            if (!Schema::hasColumn('units', 'mercado_pago_connected_at')) {
                $table->timestamp('mercado_pago_connected_at')->nullable();
                $table->comment('Data/hora que Mercado Pago foi conectado');
            }
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn([
                'mercado_pago_access_token',
                'mercado_pago_user_id',
                'mercado_pago_connected_at',
            ]);
        });
    }
};
