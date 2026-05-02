<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_addresses', function (Blueprint $table): void {
            $table->char('estado', 2)->nullable()->after('cidade');
        });
    }

    public function down(): void
    {
        Schema::table('store_addresses', function (Blueprint $table): void {
            $table->dropColumn('estado');
        });
    }
};
