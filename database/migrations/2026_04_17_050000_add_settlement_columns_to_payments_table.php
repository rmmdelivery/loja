<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('payments')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'mercado_pago_fee')) {
                $table->decimal('mercado_pago_fee', 10, 2)->default(0)->after('platform_fee');
            }

            if (! Schema::hasColumn('payments', 'seller_net_amount')) {
                $table->decimal('seller_net_amount', 10, 2)->default(0)->after('mercado_pago_fee');
            }

            if (! Schema::hasColumn('payments', 'payout_recipient_type')) {
                $table->string('payout_recipient_type')->nullable()->after('seller_net_amount');
            }

            if (! Schema::hasColumn('payments', 'payout_recipient_id')) {
                $table->unsignedBigInteger('payout_recipient_id')->nullable()->after('payout_recipient_type');
            }

            if (! Schema::hasColumn('payments', 'payout_recipient_name')) {
                $table->string('payout_recipient_name')->nullable()->after('payout_recipient_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payments')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('payments', 'mercado_pago_fee') ? 'mercado_pago_fee' : null,
                Schema::hasColumn('payments', 'seller_net_amount') ? 'seller_net_amount' : null,
                Schema::hasColumn('payments', 'payout_recipient_type') ? 'payout_recipient_type' : null,
                Schema::hasColumn('payments', 'payout_recipient_id') ? 'payout_recipient_id' : null,
                Schema::hasColumn('payments', 'payout_recipient_name') ? 'payout_recipient_name' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};