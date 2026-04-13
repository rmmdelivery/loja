<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_system')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->unique(['organization_id', 'unit_id', 'slug']);
            $table->index(['organization_id', 'unit_id', 'active']);
        });

        Schema::create('catalog_subclasses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('catalog_class_id');
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_system')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->foreign('catalog_class_id')->references('id')->on('catalog_classes')->onDelete('cascade');
            $table->unique(['catalog_class_id', 'slug']);
            $table->index(['organization_id', 'unit_id', 'active']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedBigInteger('catalog_class_id')->nullable()->after('unit_id');
            $table->unsignedBigInteger('catalog_subclass_id')->nullable()->after('catalog_class_id');

            $table->foreign('catalog_class_id')->references('id')->on('catalog_classes')->nullOnDelete();
            $table->foreign('catalog_subclass_id')->references('id')->on('catalog_subclasses')->nullOnDelete();
            $table->index(['catalog_class_id', 'catalog_subclass_id']);
        });

        Schema::create('product_sizes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('name');
            $table->string('slug');
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->unique(['product_id', 'slug']);
            $table->index(['product_id', 'active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sizes');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign(['catalog_class_id']);
            $table->dropForeign(['catalog_subclass_id']);
            $table->dropIndex(['catalog_class_id', 'catalog_subclass_id']);
            $table->dropColumn(['catalog_class_id', 'catalog_subclass_id']);
        });

        Schema::dropIfExists('catalog_subclasses');
        Schema::dropIfExists('catalog_classes');
    }
};
