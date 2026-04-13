<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('daily_promotions', function (Blueprint $table): void {
            $table->decimal('combo_price', 10, 2)->nullable()->after('description');
            $table->decimal('combo_compare_price', 10, 2)->nullable()->after('combo_price');
        });
    }

    public function down(): void
    {
        Schema::table('daily_promotions', function (Blueprint $table): void {
            $table->dropColumn(['combo_price', 'combo_compare_price']);
        });
    }
};
