<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite usa alter table limitado para FKs compostas; endurecimento aplicado em ambientes SQL completos.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('units', function (Blueprint $table): void {
            $table->unique(['organization_id', 'id'], 'units_org_id_id_unique');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'orders_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'orders_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'products_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'products_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        Schema::table('beverages', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'beverages_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'beverages_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        Schema::table('daily_promotions', function (Blueprint $table): void {
            $table->unique(['organization_id', 'unit_id', 'id'], 'daily_promotions_tenant_id_unique');
            $table->foreign(['organization_id', 'unit_id'], 'daily_promotions_org_unit_consistency_fk')
                ->references(['organization_id', 'id'])
                ->on('units')
                ->cascadeOnDelete();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'order_id'], 'payments_tenant_order_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('orders')
                ->cascadeOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'order_id'], 'order_items_tenant_order_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('orders')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'product_id'], 'order_items_tenant_product_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('products')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'beverage_id'], 'order_items_tenant_beverage_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('beverages')
                ->cascadeOnDelete();
        });

        Schema::table('daily_promotion_product', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'daily_promotion_id'], 'daily_promo_product_tenant_promo_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('daily_promotions')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'product_id'], 'daily_promo_product_tenant_product_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('products')
                ->cascadeOnDelete();
        });

        Schema::table('daily_promotion_beverage', function (Blueprint $table): void {
            $table->foreign(['organization_id', 'unit_id', 'daily_promotion_id'], 'daily_promo_beverage_tenant_promo_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('daily_promotions')
                ->cascadeOnDelete();

            $table->foreign(['organization_id', 'unit_id', 'beverage_id'], 'daily_promo_beverage_tenant_beverage_fk')
                ->references(['organization_id', 'unit_id', 'id'])
                ->on('beverages')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('daily_promotion_beverage', function (Blueprint $table): void {
            $table->dropForeign('daily_promo_beverage_tenant_beverage_fk');
            $table->dropForeign('daily_promo_beverage_tenant_promo_fk');
        });

        Schema::table('daily_promotion_product', function (Blueprint $table): void {
            $table->dropForeign('daily_promo_product_tenant_product_fk');
            $table->dropForeign('daily_promo_product_tenant_promo_fk');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropForeign('order_items_tenant_beverage_fk');
            $table->dropForeign('order_items_tenant_product_fk');
            $table->dropForeign('order_items_tenant_order_fk');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign('payments_tenant_order_fk');
        });

        Schema::table('daily_promotions', function (Blueprint $table): void {
            $table->dropForeign('daily_promotions_org_unit_consistency_fk');
            $table->dropUnique('daily_promotions_tenant_id_unique');
        });

        Schema::table('beverages', function (Blueprint $table): void {
            $table->dropForeign('beverages_org_unit_consistency_fk');
            $table->dropUnique('beverages_tenant_id_unique');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign('products_org_unit_consistency_fk');
            $table->dropUnique('products_tenant_id_unique');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign('orders_org_unit_consistency_fk');
            $table->dropUnique('orders_tenant_id_unique');
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->dropUnique('units_org_id_id_unique');
        });
    }
};
