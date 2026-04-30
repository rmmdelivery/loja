<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promotion_combos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('name', 140);
            $table->string('description', 500)->nullable();
            $table->decimal('combo_price', 10, 2);
            $table->decimal('combo_compare_price', 10, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'unit_id', 'active'], 'promotion_combos_tenant_active_idx');
            $table->index(['organization_id', 'unit_id', 'sort_order'], 'promotion_combos_tenant_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_combos');
    }
};
