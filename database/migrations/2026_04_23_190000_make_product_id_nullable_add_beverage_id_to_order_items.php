<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            // Torna product_id nullable para suportar itens que não são produtos (bebidas, combos)
            if (Schema::hasColumn('order_items', 'product_id')) {
                $table->unsignedBigInteger('product_id')->nullable()->change();
            }

            // Adiciona beverage_id para bebidas avulsas
            if (! Schema::hasColumn('order_items', 'beverage_id')) {
                $table->foreignId('beverage_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('beverages')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'beverage_id')) {
                $table->dropForeign(['beverage_id']);
                $table->dropColumn('beverage_id');
            }
            if (Schema::hasColumn('order_items', 'product_id')) {
                $table->unsignedBigInteger('product_id')->nullable(false)->change();
            }
        });
    }
};
