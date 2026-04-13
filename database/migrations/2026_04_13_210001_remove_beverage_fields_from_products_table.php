<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['global_beverage_id']);
            $table->dropIndex(['global_beverage_id']);
            $table->dropColumn([
                'global_beverage_id',
                'beverage_brand',
                'beverage_volume_ml',
                'beverage_package_type',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('global_beverage_id')->nullable()->after('catalog_subclass_id');
            $table->string('beverage_brand')->nullable()->after('sku');
            $table->unsignedInteger('beverage_volume_ml')->nullable()->after('beverage_brand');
            $table->string('beverage_package_type', 40)->nullable()->after('beverage_volume_ml');
            
            $table->foreign('global_beverage_id')->references('id')->on('global_beverages')->nullOnDelete();
            $table->index(['global_beverage_id']);
        });
    }
};
