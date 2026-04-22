<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pizza_size_templates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('name', 80);
            $table->unsignedSmallInteger('slice_count');
            $table->decimal('diameter_cm', 6, 2);
            $table->unsignedSmallInteger('flavors_allowed');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'unit_id', 'active', 'sort_order'], 'pizza_size_templates_tenant_active_sort_idx');
            $table->index(['organization_id', 'unit_id', 'name'], 'pizza_size_templates_tenant_name_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pizza_size_templates');
    }
};
