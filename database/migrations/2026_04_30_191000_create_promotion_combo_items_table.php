<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promotion_combo_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('promotion_combo_id')->constrained('promotion_combos')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->enum('item_type', ['product', 'beverage']);
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('beverage_id')->nullable()->constrained('beverages')->nullOnDelete();
            $table->string('product_price_slug', 100)->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['promotion_combo_id', 'sort_order'], 'combo_items_combo_sort_idx');
            $table->index(['organization_id', 'unit_id'], 'combo_items_tenant_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_combo_items');
    }
};
