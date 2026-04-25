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

        Schema::table('users', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'users_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'users_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        Schema::table('addresses', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'addresses_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'user_id'], 'addresses_tenant_user_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('users')
                ->cascadeOnDelete();
        });

        Schema::table('store_addresses', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'store_addresses_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        Schema::table('delivery_zones', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'delivery_zones_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'user_id'], 'orders_tenant_user_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('users')
                ->cascadeOnDelete();
        });

        Schema::table('catalog_classes', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'catalog_classes_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'catalog_classes_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        Schema::table('catalog_subclasses', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'catalog_subclasses_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'catalog_subclasses_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'catalog_class_id'], 'catalog_subclasses_tenant_class_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_classes')
                ->cascadeOnDelete();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'catalog_class_id'], 'products_tenant_class_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_classes')
                ->nullOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'catalog_subclass_id'], 'products_tenant_subclass_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_subclasses')
                ->nullOnDelete();
        });

        Schema::table('product_price', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'product_price_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'product_price_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'product_id'], 'product_price_tenant_product_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('products')
                ->cascadeOnDelete();
        });

        Schema::table('product_additionals', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id'], 'product_additionals_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'catalog_class_id'], 'product_additionals_tenant_class_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_classes')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'catalog_subclass_id'], 'product_additionals_tenant_subclass_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_subclasses')
                ->nullOnDelete();
        });

        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'pizza_size_templates_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'pizza_size_templates_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'catalog_class_id'], 'pizza_size_templates_tenant_class_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('catalog_classes')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            $table->dropForeign('pizza_size_templates_tenant_class_fk');
            $table->dropForeign('pizza_size_templates_org_unit_consistency_fk');
            $table->dropUnique('pizza_size_templates_tenant_id_unique');
        });

        Schema::table('product_additionals', function (Blueprint $table): void {
            $table->dropForeign('product_additionals_tenant_subclass_fk');
            $table->dropForeign('product_additionals_tenant_class_fk');
            $table->dropForeign('product_additionals_org_unit_consistency_fk');
        });

        Schema::table('product_price', function (Blueprint $table): void {
            $table->dropForeign('product_price_tenant_product_fk');
            $table->dropForeign('product_price_org_unit_consistency_fk');
            $table->dropUnique('product_price_tenant_id_unique');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign('products_tenant_subclass_fk');
            $table->dropForeign('products_tenant_class_fk');
        });

        Schema::table('catalog_subclasses', function (Blueprint $table): void {
            $table->dropForeign('catalog_subclasses_tenant_class_fk');
            $table->dropForeign('catalog_subclasses_org_unit_consistency_fk');
            $table->dropUnique('catalog_subclasses_tenant_id_unique');
        });

        Schema::table('catalog_classes', function (Blueprint $table): void {
            $table->dropForeign('catalog_classes_org_unit_consistency_fk');
            $table->dropUnique('catalog_classes_tenant_id_unique');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign('orders_tenant_user_fk');
        });

        Schema::table('delivery_zones', function (Blueprint $table): void {
            $table->dropForeign('delivery_zones_org_unit_consistency_fk');
        });

        Schema::table('store_addresses', function (Blueprint $table): void {
            $table->dropForeign('store_addresses_org_unit_consistency_fk');
        });

        Schema::table('addresses', function (Blueprint $table): void {
            $table->dropForeign('addresses_tenant_user_fk');
            $table->dropForeign('addresses_org_unit_consistency_fk');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign('users_org_unit_consistency_fk');
            $table->dropUnique('users_tenant_id_unique');
        });
    }
};
