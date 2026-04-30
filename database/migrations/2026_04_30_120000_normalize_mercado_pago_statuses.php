<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('payments')
                ->where('status', 'paid')
                ->update(['status' => 'approved']);

            DB::table('payments')
                ->where('status', 'canceled')
                ->update(['status' => 'cancelled']);

            DB::table('orders')
                ->where('payment_status', 'paid')
                ->update(['payment_status' => 'approved']);

            DB::table('orders')
                ->where('payment_status', 'canceled')
                ->update(['payment_status' => 'cancelled']);

            DB::table('orders')
                ->whereNull('payment_status')
                ->where('status', 'pending')
                ->update(['payment_status' => 'pending']);

            DB::table('orders')
                ->whereNull('payment_status')
                ->where('status', 'paid')
                ->update(['payment_status' => 'approved']);

            DB::table('orders')
                ->whereNull('payment_status')
                ->where('status', 'cancelled')
                ->update(['payment_status' => 'cancelled']);

            DB::table('orders')
                ->whereNull('payment_status')
                ->where('status', 'refunded')
                ->update(['payment_status' => 'refunded']);
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::table('payments')
                ->where('status', 'approved')
                ->update(['status' => 'paid']);

            DB::table('payments')
                ->where('status', 'cancelled')
                ->update(['status' => 'canceled']);

            DB::table('orders')
                ->where('payment_status', 'approved')
                ->update(['payment_status' => 'paid']);

            DB::table('orders')
                ->where('payment_status', 'cancelled')
                ->update(['payment_status' => 'canceled']);
        });
    }
};
