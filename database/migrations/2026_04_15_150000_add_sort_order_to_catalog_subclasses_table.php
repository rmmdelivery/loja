<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_subclasses', function (Blueprint $table): void {
            $table->unsignedSmallInteger('sort_order')->default(0)->after('slug');
            $table->index(['catalog_class_id', 'active', 'sort_order'], 'catalog_subclasses_class_active_sort_index');
        });

        $groupedSubclasses = DB::table('catalog_subclasses')
            ->select('catalog_class_id')
            ->distinct()
            ->get();

        foreach ($groupedSubclasses as $group) {
            $subclasses = DB::table('catalog_subclasses')
                ->where('catalog_class_id', $group->catalog_class_id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(['id']);

            foreach ($subclasses as $index => $subclass) {
                DB::table('catalog_subclasses')
                    ->where('id', $subclass->id)
                    ->update(['sort_order' => ($index + 1) * 10]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('catalog_subclasses', function (Blueprint $table): void {
            $table->dropIndex('catalog_subclasses_class_active_sort_index');
            $table->dropColumn('sort_order');
        });
    }
};