<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            try {
                $table->dropUnique('products_sku_unique');
            } catch (\Throwable $e) {
                // Ignora se o indice nao existir no ambiente atual.
            }

            $table->unique(['organization_id', 'unit_id', 'sku'], 'products_tenant_sku_unique');
        });

        Schema::table('beverages', function (Blueprint $table) {
            try {
                $table->dropUnique('beverages_sku_unique');
            } catch (\Throwable $e) {
                // Ignora se o indice nao existir no ambiente atual.
            }

            $table->unique(['organization_id', 'unit_id', 'sku'], 'beverages_tenant_sku_unique');
        });

        Schema::table('addresses', function (Blueprint $table) {
            try {
                $table->dropUnique('addresses_phone_digits_unique');
            } catch (\Throwable $e) {
                // Ignora se o indice nao existir no ambiente atual.
            }

            $table->unique(['organization_id', 'unit_id', 'phone_digits'], 'addresses_tenant_phone_digits_unique');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            try {
                $table->dropUnique('products_tenant_sku_unique');
            } catch (\Throwable $e) {
                // Ignora se o indice nao existir no ambiente atual.
            }

            $table->unique('sku', 'products_sku_unique');
        });

        Schema::table('beverages', function (Blueprint $table) {
            try {
                $table->dropUnique('beverages_tenant_sku_unique');
            } catch (\Throwable $e) {
                // Ignora se o indice nao existir no ambiente atual.
            }

            $table->unique('sku', 'beverages_sku_unique');
        });

        Schema::table('addresses', function (Blueprint $table) {
            try {
                $table->dropUnique('addresses_tenant_phone_digits_unique');
            } catch (\Throwable $e) {
                // Ignora se o indice nao existir no ambiente atual.
            }

            $table->unique('phone_digits', 'addresses_phone_digits_unique');
        });
    }
};
