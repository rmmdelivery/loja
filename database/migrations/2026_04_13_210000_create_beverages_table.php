<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beverages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('global_beverage_id')->nullable();
            
            $table->string('sku')->nullable()->unique();
            $table->string('brand');
            $table->string('name'); // sabor/flavor
            $table->unsignedInteger('volume_ml')->nullable();
            $table->string('package_type', 40)->nullable(); // lata, garrafa, long_neck, pet, vidro, outro
            
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('cost_price', 10, 2)->default(0);
            
            $table->string('image_url')->nullable();
            $table->string('image_path')->nullable();
            
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            $table->foreign('unit_id')->references('id')->on('units')->cascadeOnDelete();
            $table->foreign('global_beverage_id')->references('id')->on('global_beverages')->nullOnDelete();
            
            $table->index(['organization_id', 'unit_id']);
            $table->index(['brand', 'name']);
            $table->index(['active']);
            $table->index(['global_beverage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beverages');
    }
};
