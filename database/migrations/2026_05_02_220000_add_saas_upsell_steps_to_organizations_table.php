<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->unsignedTinyInteger('saas_upsell_steps')->default(0)->after('saas_commission_percentage');
            $table->index('saas_upsell_steps');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            if (Schema::hasColumn('organizations', 'saas_upsell_steps')) {
                $indexes = \Illuminate\Support\Facades\DB::select("SHOW INDEX FROM `organizations` WHERE Key_name = 'organizations_saas_upsell_steps_index'");
                if (count($indexes) > 0) {
                    $table->dropIndex(['saas_upsell_steps']);
                }
                $table->dropColumn('saas_upsell_steps');
            }
        });
    }
};
