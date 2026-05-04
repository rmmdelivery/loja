<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table): void {
            $table->timestamp('trial_starts_at')->nullable()->after('slug_released_at');
            $table->timestamp('trial_ends_at')->nullable()->after('trial_starts_at');
            $table->timestamp('trial_revoked_at')->nullable()->after('trial_ends_at');
            $table->string('trial_revoked_reason', 120)->nullable()->after('trial_revoked_at');
            $table->unsignedTinyInteger('saas_upsell_steps')->default(0)->after('trial_revoked_reason');

            $table->index('trial_ends_at');
            $table->index('trial_revoked_at');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table): void {
            $table->dropIndex(['trial_ends_at']);
            $table->dropIndex(['trial_revoked_at']);
            $table->dropColumn(['trial_starts_at', 'trial_ends_at', 'trial_revoked_at', 'trial_revoked_reason', 'saas_upsell_steps']);
        });
    }
};
