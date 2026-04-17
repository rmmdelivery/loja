<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('cep', 9);
            $table->string('logradouro', 255);
            $table->string('numero', 50);
            $table->string('bairro', 120);
            $table->string('cidade', 120);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            $table->foreign('unit_id')->references('id')->on('units')->cascadeOnDelete();
            $table->unique(['organization_id', 'unit_id'], 'store_addresses_tenant_unique');
            $table->index(['latitude', 'longitude'], 'store_addresses_coordinates_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_addresses');
    }
};