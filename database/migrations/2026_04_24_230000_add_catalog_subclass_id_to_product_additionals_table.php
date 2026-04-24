<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_additionals', function (Blueprint $table): void {
            $table->unsignedBigInteger('catalog_subclass_id')->nullable()->after('catalog_class_id');
            $table->foreign('catalog_subclass_id')->references('id')->on('catalog_subclasses')->nullOnDelete();
            $table->index(['organization_id', 'unit_id', 'catalog_class_id', 'catalog_subclass_id', 'active', 'sort_order'], 'product_additionals_lookup_subclass_idx');
        });
    }

    public function down(): void
    {
        Schema::table('product_additionals', function (Blueprint $table): void {
            $table->dropIndex('product_additionals_lookup_subclass_idx');
            $table->dropForeign(['catalog_subclass_id']);
            $table->dropColumn('catalog_subclass_id');
        });
    }
};
