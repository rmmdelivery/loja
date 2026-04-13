<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('daily_promotions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->date('promotion_date');
            $table->string('title', 120);
            $table->string('description', 500)->nullable();
            $table->boolean('active')->default(false);
            $table->timestamps();

            $table->unique(['organization_id', 'unit_id', 'promotion_date'], 'daily_promotions_unique_tenant_day');
        });

        Schema::create('daily_promotion_product', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_promotion_id')->constrained('daily_promotions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['daily_promotion_id', 'product_id'], 'daily_promotion_product_unique');
        });

        Schema::create('daily_promotion_beverage', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_promotion_id')->constrained('daily_promotions')->cascadeOnDelete();
            $table->foreignId('beverage_id')->constrained('beverages')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['daily_promotion_id', 'beverage_id'], 'daily_promotion_beverage_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_promotion_beverage');
        Schema::dropIfExists('daily_promotion_product');
        Schema::dropIfExists('daily_promotions');
    }
};
