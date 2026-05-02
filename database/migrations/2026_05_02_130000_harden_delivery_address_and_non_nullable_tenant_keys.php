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

        $this->assertNoNullTenantRows('addresses');
        $this->assertNoNullTenantRows('orders');
        $this->assertNoNullTenantRows('order_items');
        $this->assertNoNullTenantRows('users');

        $this->addUniqueIfMissing('addresses', ['organization_id', 'unit_id', 'id'], 'addresses_tenant_id_unique');
        $this->addForeignIfMissing('orders', 'orders_tenant_delivery_address_fk', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'delivery_address_id'], 'orders_tenant_delivery_address_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('addresses');
        });

        Schema::table('addresses', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable(false)->change();
            $table->unsignedBigInteger('unit_id')->nullable(false)->change();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable(false)->change();
            $table->unsignedBigInteger('unit_id')->nullable(false)->change();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable(false)->change();
            $table->unsignedBigInteger('unit_id')->nullable(false)->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable(false)->change();
            $table->unsignedBigInteger('unit_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable()->change();
            $table->unsignedBigInteger('unit_id')->nullable()->change();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable()->change();
            $table->unsignedBigInteger('unit_id')->nullable()->change();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable()->change();
            $table->unsignedBigInteger('unit_id')->nullable()->change();
        });

        Schema::table('addresses', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable()->change();
            $table->unsignedBigInteger('unit_id')->nullable()->change();
        });

        $this->dropForeignIfExists('orders', 'orders_tenant_delivery_address_fk');
        $this->dropUniqueIfExists('addresses', 'addresses_tenant_id_unique');
    }

    private function assertNoNullTenantRows(string $tableName): void
    {
        $hasNullTenant = DB::table($tableName)
            ->whereNull('organization_id')
            ->orWhereNull('unit_id')
            ->exists();

        if ($hasNullTenant) {
            throw new \RuntimeException("Nao foi possivel endurecer {$tableName}: existem registros com tenant nulo.");
        }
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

    private function addForeignIfMissing(string $tableName, string $constraintName, Closure $definition): void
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
