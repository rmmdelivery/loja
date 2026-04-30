<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'producao')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('producao', 20)->default('aguardando')->after('fulfillment_status');
            });
        }

        DB::table('orders')
            ->whereNull('producao')
            ->update(['producao' => 'aguardando']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'producao')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropColumn('producao');
            });
        }
    }
};
