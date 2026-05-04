<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->timestamp('trial_starts_at')->nullable()->after('slug_released_at');
            $table->timestamp('trial_ends_at')->nullable()->after('trial_starts_at');
            $table->timestamp('trial_revoked_at')->nullable()->after('trial_ends_at');
            $table->string('trial_revoked_reason', 120)->nullable()->after('trial_revoked_at');
            $table->index('trial_ends_at');
            $table->index('trial_revoked_at');
        });

        DB::table('organizations')
            ->whereNull('trial_starts_at')
            ->update([
                'trial_starts_at' => DB::raw('created_at'),
                'trial_ends_at' => DB::raw('DATE_ADD(created_at, INTERVAL 30 DAY)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            foreach (['organizations_trial_ends_at_index', 'organizations_trial_revoked_at_index'] as $idx) {
                $exists = DB::select("SHOW INDEX FROM `organizations` WHERE Key_name = ?", [$idx]);
                if ($exists) {
                    $table->dropIndex($idx);
                }
            }
            $cols = array_filter(['trial_starts_at', 'trial_ends_at', 'trial_revoked_at', 'trial_revoked_reason'], fn($c) => Schema::hasColumn('organizations', $c));
            if ($cols) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
