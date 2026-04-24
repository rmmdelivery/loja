<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_promotion_product', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable()->after('id');
            $table->unsignedBigInteger('unit_id')->nullable()->after('organization_id');
        });

        DB::table('daily_promotion_product')
            ->join('daily_promotions', 'daily_promotions.id', '=', 'daily_promotion_product.daily_promotion_id')
            ->select([
                'daily_promotion_product.id as id',
                'daily_promotions.organization_id as organization_id',
                'daily_promotions.unit_id as unit_id',
            ])
            ->orderBy('daily_promotion_product.id')
            ->get()
            ->each(static function (object $row): void {
                DB::table('daily_promotion_product')
                    ->where('id', $row->id)
                    ->update([
                        'organization_id' => $row->organization_id,
                        'unit_id' => $row->unit_id,
                    ]);
            });

        Schema::table('daily_promotion_beverage', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable()->after('id');
            $table->unsignedBigInteger('unit_id')->nullable()->after('organization_id');
        });

        DB::table('daily_promotion_beverage')
            ->join('daily_promotions', 'daily_promotions.id', '=', 'daily_promotion_beverage.daily_promotion_id')
            ->select([
                'daily_promotion_beverage.id as id',
                'daily_promotions.organization_id as organization_id',
                'daily_promotions.unit_id as unit_id',
            ])
            ->orderBy('daily_promotion_beverage.id')
            ->get()
            ->each(static function (object $row): void {
                DB::table('daily_promotion_beverage')
                    ->where('id', $row->id)
                    ->update([
                        'organization_id' => $row->organization_id,
                        'unit_id' => $row->unit_id,
                    ]);
            });

        $missingProductPivotTenantCount = DB::table('daily_promotion_product')
            ->whereNull('organization_id')
            ->orWhereNull('unit_id')
            ->count();

        if ($missingProductPivotTenantCount > 0) {
            throw new RuntimeException('Nao foi possivel preencher organization_id/unit_id em daily_promotion_product.');
        }

        $missingBeveragePivotTenantCount = DB::table('daily_promotion_beverage')
            ->whereNull('organization_id')
            ->orWhereNull('unit_id')
            ->count();

        if ($missingBeveragePivotTenantCount > 0) {
            throw new RuntimeException('Nao foi possivel preencher organization_id/unit_id em daily_promotion_beverage.');
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE daily_promotion_product MODIFY organization_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE daily_promotion_product MODIFY unit_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE daily_promotion_beverage MODIFY organization_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE daily_promotion_beverage MODIFY unit_id BIGINT UNSIGNED NOT NULL');
        }

        Schema::table('daily_promotion_product', function (Blueprint $table): void {
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->index(['organization_id', 'unit_id', 'daily_promotion_id'], 'daily_promotion_product_tenant_idx');
        });

        Schema::table('daily_promotion_beverage', function (Blueprint $table): void {
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->index(['organization_id', 'unit_id', 'daily_promotion_id'], 'daily_promotion_beverage_tenant_idx');
        });
    }

    public function down(): void
    {
        Schema::table('daily_promotion_product', function (Blueprint $table): void {
            $table->dropIndex('daily_promotion_product_tenant_idx');
            $table->dropForeign(['organization_id']);
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['organization_id', 'unit_id']);
        });

        Schema::table('daily_promotion_beverage', function (Blueprint $table): void {
            $table->dropIndex('daily_promotion_beverage_tenant_idx');
            $table->dropForeign(['organization_id']);
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['organization_id', 'unit_id']);
        });
    }
};
