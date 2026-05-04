<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if ($this->indexExists('products', 'products_sku_unique')) {
                $table->dropUnique('products_sku_unique');
            }
            if (! $this->indexExists('products', 'products_tenant_sku_unique')) {
                $table->unique(['organization_id', 'unit_id', 'sku'], 'products_tenant_sku_unique');
            }
        });

        Schema::table('beverages', function (Blueprint $table) {
            if ($this->indexExists('beverages', 'beverages_sku_unique')) {
                $table->dropUnique('beverages_sku_unique');
            }
            if (! $this->indexExists('beverages', 'beverages_tenant_sku_unique')) {
                $table->unique(['organization_id', 'unit_id', 'sku'], 'beverages_tenant_sku_unique');
            }
        });

        Schema::table('addresses', function (Blueprint $table) {
            if ($this->indexExists('addresses', 'addresses_phone_digits_unique')) {
                $table->dropUnique('addresses_phone_digits_unique');
            }
            if (! $this->indexExists('addresses', 'addresses_tenant_phone_digits_unique')) {
                $table->unique(['organization_id', 'unit_id', 'phone_digits'], 'addresses_tenant_phone_digits_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if ($this->indexExists('products', 'products_tenant_sku_unique')) {
                $table->dropUnique('products_tenant_sku_unique');
            }
            if (! $this->indexExists('products', 'products_sku_unique') && ! $this->hasUniqueViolation('products', 'sku')) {
                $table->unique('sku', 'products_sku_unique');
            }
        });

        Schema::table('beverages', function (Blueprint $table) {
            if ($this->indexExists('beverages', 'beverages_tenant_sku_unique')) {
                $table->dropUnique('beverages_tenant_sku_unique');
            }
            if (! $this->indexExists('beverages', 'beverages_sku_unique') && ! $this->hasUniqueViolation('beverages', 'sku')) {
                $table->unique('sku', 'beverages_sku_unique');
            }
        });

        Schema::table('addresses', function (Blueprint $table) {
            if ($this->indexExists('addresses', 'addresses_tenant_phone_digits_unique')) {
                $table->dropUnique('addresses_tenant_phone_digits_unique');
            }
            if (! $this->indexExists('addresses', 'addresses_phone_digits_unique') && ! $this->hasUniqueViolation('addresses', 'phone_digits')) {
                $table->unique('phone_digits', 'addresses_phone_digits_unique');
            }
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $result = DB::selectOne(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            [$table, $indexName]
        );

        return $result !== null;
    }

    private function hasUniqueViolation(string $table, string $column): bool
    {
        $result = DB::selectOne(
            "SELECT COUNT(*) AS total, COUNT(DISTINCT `{$column}`) AS distinct_total FROM `{$table}`"
        );

        if ($result === null) {
            return false;
        }

        return (int) $result->total !== (int) $result->distinct_total;
    }
};
