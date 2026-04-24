<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_price', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable()->after('id');
            $table->unsignedBigInteger('unit_id')->nullable()->after('organization_id');
        });

        DB::table('product_price')
            ->join('products', 'products.id', '=', 'product_price.product_id')
            ->select([
                'product_price.id as id',
                'products.organization_id as organization_id',
                'products.unit_id as unit_id',
            ])
            ->orderBy('product_price.id')
            ->get()
            ->each(static function (object $row): void {
                DB::table('product_price')
                    ->where('id', $row->id)
                    ->update([
                        'organization_id' => $row->organization_id,
                        'unit_id' => $row->unit_id,
                    ]);
            });

        $missingTenantCount = DB::table('product_price')
            ->whereNull('organization_id')
            ->orWhereNull('unit_id')
            ->count();

        if ($missingTenantCount > 0) {
            throw new RuntimeException('Nao foi possivel preencher organization_id/unit_id em product_price.');
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE product_price MODIFY organization_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE product_price MODIFY unit_id BIGINT UNSIGNED NOT NULL');
        }

        Schema::table('product_price', function (Blueprint $table): void {
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->index(['organization_id', 'unit_id', 'product_id', 'active', 'sort_order'], 'product_price_tenant_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::table('product_price', function (Blueprint $table): void {
            $table->dropIndex('product_price_tenant_lookup_idx');
            $table->dropForeign(['organization_id']);
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['organization_id', 'unit_id']);
        });
    }
};
