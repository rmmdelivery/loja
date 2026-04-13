<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('global_beverages', function (Blueprint $table): void {
            $table->id();
            $table->string('barcode', 64)->nullable()->unique();
            $table->string('brand');
            $table->string('name');
            $table->unsignedInteger('volume_ml')->nullable();
            $table->string('package_type', 40)->nullable();
            $table->string('image_url')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['brand', 'name']);
            $table->index(['active', 'package_type']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedBigInteger('global_beverage_id')->nullable()->after('catalog_subclass_id');
            $table->string('beverage_brand')->nullable()->after('sku');
            $table->unsignedInteger('beverage_volume_ml')->nullable()->after('beverage_brand');
            $table->string('beverage_package_type', 40)->nullable()->after('beverage_volume_ml');

            $table->foreign('global_beverage_id')->references('id')->on('global_beverages')->nullOnDelete();
            $table->index(['global_beverage_id']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign(['global_beverage_id']);
            $table->dropIndex(['global_beverage_id']);
            $table->dropColumn([
                'global_beverage_id',
                'beverage_brand',
                'beverage_volume_ml',
                'beverage_package_type',
            ]);
        });

        Schema::dropIfExists('global_beverages');
    }
};
