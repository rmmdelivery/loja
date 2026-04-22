<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            $table->unsignedBigInteger('catalog_class_id')->nullable()->after('unit_id');
            $table->index(['organization_id', 'unit_id', 'catalog_class_id', 'active'], 'pizza_size_templates_tenant_class_active_idx');
            $table->foreign('catalog_class_id')->references('id')->on('catalog_classes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            $table->dropForeign(['catalog_class_id']);
            $table->dropIndex('pizza_size_templates_tenant_class_active_idx');
            $table->dropColumn('catalog_class_id');
        });
    }
};
