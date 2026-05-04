<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        // Pré-condições para FKs compostas (evita falha quando esta migration roda sem a 010000 aplicada).
        $this->addUniqueIfMissing('units', ['organization_id', 'id'], 'units_org_id_id_unique');
        $this->addUniqueIfMissing('products', ['organization_id', 'unit_id', 'id'], 'products_tenant_id_unique');

        $this->addUniqueIfMissing('users', ['organization_id', 'unit_id', 'id'], 'users_tenant_id_unique');
        $this->addForeignIfMissing('users', 'users_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'users_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        $this->addForeignIfMissing('addresses', 'addresses_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'addresses_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });
        $this->addForeignIfMissing('addresses', 'addresses_tenant_user_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'user_id'], 'addresses_tenant_user_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('users')
                ->cascadeOnDelete();
        });

        $this->addForeignIfMissing('store_addresses', 'store_addresses_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'store_addresses_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        $this->addForeignIfMissing('delivery_zones', 'delivery_zones_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'delivery_zones_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        $this->addForeignIfMissing('orders', 'orders_tenant_user_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'user_id'], 'orders_tenant_user_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('users')
                ->cascadeOnDelete();
        });

        $this->addUniqueIfMissing('catalog_classes', ['organization_id', 'unit_id', 'id'], 'catalog_classes_tenant_id_unique');
        $this->addForeignIfMissing('catalog_classes', 'catalog_classes_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'catalog_classes_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        $this->addUniqueIfMissing('catalog_subclasses', ['organization_id', 'unit_id', 'id'], 'catalog_subclasses_tenant_id_unique');
        $this->addForeignIfMissing('catalog_subclasses', 'catalog_subclasses_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'catalog_subclasses_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });
        $this->addForeignIfMissing('catalog_subclasses', 'catalog_subclasses_tenant_class_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'catalog_class_id'], 'catalog_subclasses_tenant_class_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_classes')
                ->cascadeOnDelete();
        });

        $this->addForeignIfMissing('products', 'products_tenant_class_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'catalog_class_id'], 'products_tenant_class_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_classes')
                ->nullOnDelete();
        });
        $this->addForeignIfMissing('products', 'products_tenant_subclass_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'catalog_subclass_id'], 'products_tenant_subclass_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_subclasses')
                ->nullOnDelete();
        });

        $this->addUniqueIfMissing('product_price', ['organization_id', 'unit_id', 'id'], 'product_price_tenant_id_unique');
        $this->addForeignIfMissing('product_price', 'product_price_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'product_price_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });
        $this->addForeignIfMissing('product_price', 'product_price_tenant_product_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'product_id'], 'product_price_tenant_product_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('products')
                ->cascadeOnDelete();
        });

        $this->addForeignIfMissing('product_additionals', 'product_additionals_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'product_additionals_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });
        $this->addForeignIfMissing('product_additionals', 'product_additionals_tenant_class_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'catalog_class_id'], 'product_additionals_tenant_class_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_classes')
                ->cascadeOnDelete();
        });

        $this->addUniqueIfMissing('pizza_size_templates', ['organization_id', 'unit_id', 'id'], 'pizza_size_templates_tenant_id_unique');
        $this->addForeignIfMissing('pizza_size_templates', 'pizza_size_templates_org_unit_consistency_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'pizza_size_templates_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $this->dropForeignIfExists('pizza_size_templates', 'pizza_size_templates_org_unit_consistency_fk');
        $this->dropUniqueIfExists('pizza_size_templates', 'pizza_size_templates_tenant_id_unique');

        $this->dropForeignIfExists('product_additionals', 'product_additionals_tenant_class_fk');
        $this->dropForeignIfExists('product_additionals', 'product_additionals_org_unit_consistency_fk');

        $this->dropForeignIfExists('product_price', 'product_price_tenant_product_fk');
        $this->dropForeignIfExists('product_price', 'product_price_org_unit_consistency_fk');
        $this->dropUniqueIfExists('product_price', 'product_price_tenant_id_unique');

        // FKs de products referenciam catalog_subclasses e catalog_classes;
        // precisam ser removidas antes dos unique indexes referenciados.
        $this->dropForeignIfExists('products', 'products_tenant_subclass_fk');
        $this->dropForeignIfExists('products', 'products_tenant_class_fk');

        $this->dropForeignIfExists('catalog_subclasses', 'catalog_subclasses_tenant_class_fk');
        $this->dropForeignIfExists('catalog_subclasses', 'catalog_subclasses_org_unit_consistency_fk');
        $this->dropUniqueIfExists('catalog_subclasses', 'catalog_subclasses_tenant_id_unique');

        $this->dropForeignIfExists('catalog_classes', 'catalog_classes_org_unit_consistency_fk');
        $this->dropUniqueIfExists('catalog_classes', 'catalog_classes_tenant_id_unique');

        $this->dropForeignIfExists('orders', 'orders_tenant_user_fk');
        $this->dropForeignIfExists('delivery_zones', 'delivery_zones_org_unit_consistency_fk');
        $this->dropForeignIfExists('store_addresses', 'store_addresses_org_unit_consistency_fk');
        $this->dropForeignIfExists('addresses', 'addresses_tenant_user_fk');
        $this->dropForeignIfExists('addresses', 'addresses_org_unit_consistency_fk');
        $this->dropForeignIfExists('users', 'users_org_unit_consistency_fk');
        $this->dropUniqueIfExists('users', 'users_tenant_id_unique');
    }

    private function addUniqueIfMissing(string $tableName, array $columns, string $indexName): void
    {
        if ($this->indexExists($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
            $table->unique($columns, $indexName);
        });
    }

    private function addForeignIfMissing(string $tableName, string $constraintName, \Closure $definition): void
    {
        if ($this->foreignKeyExists($tableName, $constraintName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($definition): void {
            $definition($table);
        });
    }

    private function dropForeignIfExists(string $tableName, string $constraintName): void
    {
        if (! $this->foreignKeyExists($tableName, $constraintName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($constraintName): void {
            $table->dropForeign($constraintName);
        });
    }

    private function dropUniqueIfExists(string $tableName, string $indexName): void
    {
        if (! $this->indexExists($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
            $table->dropUnique($indexName);
        });
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $result = DB::selectOne(
                'SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
                [$tableName, $indexName]
            );

            return $result !== null;
        }

        if ($driver === 'pgsql') {
            $result = DB::selectOne(
                'SELECT 1 FROM pg_indexes WHERE schemaname = current_schema() AND tablename = ? AND indexname = ? LIMIT 1',
                [$tableName, $indexName]
            );

            return $result !== null;
        }

        return false;
    }

    private function foreignKeyExists(string $tableName, string $constraintName): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $result = DB::selectOne(
                'SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = ? AND constraint_name = ? AND constraint_type = ? LIMIT 1',
                [$tableName, $constraintName, 'FOREIGN KEY']
            );

            return $result !== null;
        }

        if ($driver === 'pgsql') {
            $result = DB::selectOne(
                'SELECT 1 FROM information_schema.table_constraints WHERE table_schema = current_schema() AND table_name = ? AND constraint_name = ? AND constraint_type = ? LIMIT 1',
                [$tableName, $constraintName, 'FOREIGN KEY']
            );

            return $result !== null;
        }

        return false;
    }
};
