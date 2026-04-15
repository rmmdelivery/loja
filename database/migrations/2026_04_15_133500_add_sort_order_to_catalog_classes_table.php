<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_classes', function (Blueprint $table): void {
            $table->unsignedSmallInteger('sort_order')->default(0)->after('slug');
            $table->index(['organization_id', 'unit_id', 'active', 'sort_order'], 'catalog_classes_tenant_active_sort_index');
        });

        $systemOrder = [
            'bebidas' => 10,
            'lanches' => 20,
            'porcoes' => 30,
            'massas' => 40,
            'pizzas' => 50,
            'outros' => 60,
        ];

        $groupedClasses = DB::table('catalog_classes')
            ->select('organization_id', 'unit_id')
            ->distinct()
            ->get();

        foreach ($groupedClasses as $group) {
            $classes = DB::table('catalog_classes')
                ->where('organization_id', $group->organization_id)
                ->where('unit_id', $group->unit_id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(['id', 'slug']);

            $nextCustomSort = 100;

            foreach ($classes as $class) {
                $sortOrder = $systemOrder[$class->slug] ?? $nextCustomSort;

                DB::table('catalog_classes')
                    ->where('id', $class->id)
                    ->update(['sort_order' => $sortOrder]);

                if (! array_key_exists($class->slug, $systemOrder)) {
                    $nextCustomSort += 10;
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('catalog_classes', function (Blueprint $table): void {
            $table->dropIndex('catalog_classes_tenant_active_sort_index');
            $table->dropColumn('sort_order');
        });
    }
};