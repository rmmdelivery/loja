<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('active')->default(true)->after('remember_token');
            $table->timestamp('deactivated_at')->nullable()->after('active');
            $table->index('active');
            $table->index('deactivated_at');
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->timestamp('deactivated_at')->nullable()->after('active');
            $table->timestamp('slug_released_at')->nullable()->after('deactivated_at');
            $table->index('deactivated_at');
            $table->index('slug_released_at');
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->timestamp('deactivated_at')->nullable()->after('active');
            $table->timestamp('slug_released_at')->nullable()->after('deactivated_at');
            $table->index('deactivated_at');
            $table->index('slug_released_at');
        });
    }

    public function down(): void
    {
        $safeDrop = function (string $tbl, array $indexes, array $cols) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl, $indexes, $cols) {
                foreach ($indexes as $idx) {
                    $exists = \Illuminate\Support\Facades\DB::select("SHOW INDEX FROM `{$tbl}` WHERE Key_name = ?", [$idx]);
                    if ($exists) {
                        $table->dropIndex($idx);
                    }
                }
                $drop = array_filter($cols, fn($c) => Schema::hasColumn($tbl, $c));
                if ($drop) {
                    $table->dropColumn(array_values($drop));
                }
            });
        };

        $safeDrop('units', ['units_deactivated_at_index', 'units_slug_released_at_index'], ['deactivated_at', 'slug_released_at']);
        $safeDrop('organizations', ['organizations_deactivated_at_index', 'organizations_slug_released_at_index'], ['deactivated_at', 'slug_released_at']);
        $safeDrop('users', ['users_active_index', 'users_deactivated_at_index'], ['active', 'deactivated_at']);
    }
};
