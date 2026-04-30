<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'producao_preparado_at')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->timestamp('producao_preparado_at')->nullable()->after('producao');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'producao_preparado_at')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropColumn('producao_preparado_at');
            });
        }
    }
};
