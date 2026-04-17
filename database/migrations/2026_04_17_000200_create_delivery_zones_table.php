<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('unit_id');
            $table->decimal('raio_km', 6, 2);
            $table->decimal('valor', 8, 2);
            $table->boolean('ativo')->default(true);
            $table->unsignedInteger('ordem')->default(1);
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            $table->foreign('unit_id')->references('id')->on('units')->cascadeOnDelete();
            $table->index(['organization_id', 'unit_id', 'ativo'], 'delivery_zones_tenant_active_idx');
            $table->unique(['organization_id', 'unit_id', 'ordem'], 'delivery_zones_tenant_order_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_zones');
    }
};