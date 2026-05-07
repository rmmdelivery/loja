<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('units')) {
            return;
        }

        $reserved = [];

        $units = DB::table('units')
            ->select('id', 'organization_id', 'slug', 'is_headquarters')
            ->orderBy('id')
            ->get();

        foreach ($units as $unit) {
            $preferredSlug = (string) $unit->slug;

            $baseSlug = Str::slug($preferredSlug);

            if ($baseSlug === '') {
                $baseSlug = 'unit-' . $unit->id;
            }

            $finalSlug = $baseSlug;
            $suffix = 2;

            while (in_array($finalSlug, $reserved, true)) {
                $finalSlug = $baseSlug . '-' . $suffix;
                $suffix++;
            }

            $reserved[] = $finalSlug;

            if ($unit->slug !== $finalSlug) {
                DB::table('units')
                    ->where('id', $unit->id)
                    ->update([
                        'slug' => $finalSlug,
                        'updated_at' => now(),
                    ]);
            }
        }

        Schema::table('units', function (Blueprint $table) {
            if ($this->indexExists('units', 'units_organization_id_slug_unique')) {
                $table->dropUnique('units_organization_id_slug_unique');
            }

            if (! $this->indexExists('units', 'units_slug_unique')) {
                $table->unique('slug');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('units')) {
            return;
        }

        Schema::table('units', function (Blueprint $table) {
            if ($this->indexExists('units', 'units_slug_unique')) {
                $table->dropUnique('units_slug_unique');
            }

            if (! $this->indexExists('units', 'units_organization_id_slug_unique')) {
                $table->unique(['organization_id', 'slug']);
            }
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();

        return match ($driver) {
            'sqlite' => $this->sqliteIndexExists($table, $indexName),
            'mysql' => $this->mysqlIndexExists($table, $indexName),
            'pgsql' => $this->pgsqlIndexExists($table, $indexName),
            default => false,
        };
    }

    private function sqliteIndexExists(string $table, string $indexName): bool
    {
        $indexes = DB::select("PRAGMA index_list('{$table}')");

        return collect($indexes)->contains(fn($index) => ($index->name ?? null) === $indexName);
    }

    private function mysqlIndexExists(string $table, string $indexName): bool
    {
        $database = DB::getDatabaseName();
        $result = DB::selectOne(
            'SELECT COUNT(*) AS aggregate FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$database, $table, $indexName]
        );

        return (int) ($result->aggregate ?? 0) > 0;
    }

    private function pgsqlIndexExists(string $table, string $indexName): bool
    {
        $result = DB::selectOne(
            'SELECT COUNT(*) AS aggregate FROM pg_indexes WHERE tablename = ? AND indexname = ?',
            [$table, $indexName]
        );

        return (int) ($result->aggregate ?? 0) > 0;
    }
};
