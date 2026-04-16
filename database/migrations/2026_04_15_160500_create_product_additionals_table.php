<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_additionals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('catalog_class_id');
            $table->string('name', 20);
            $table->decimal('price', 5, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->foreign('catalog_class_id')->references('id')->on('catalog_classes')->onDelete('cascade');
            $table->index(['organization_id', 'unit_id', 'catalog_class_id', 'active', 'sort_order'], 'product_additionals_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_additionals');
    }
};