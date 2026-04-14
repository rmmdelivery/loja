<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'customer_phone')) {
                $table->string('customer_phone', 20)->nullable()->after('customer_email');
            }

            if (! Schema::hasColumn('orders', 'delivery_address_id')) {
                $table->foreignId('delivery_address_id')->nullable()->after('customer_phone')->constrained('addresses')->nullOnDelete();
            }

            if (! Schema::hasColumn('orders', 'delivery_snapshot')) {
                $table->json('delivery_snapshot')->nullable()->after('delivery_address_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'delivery_snapshot')) {
                $table->dropColumn('delivery_snapshot');
            }

            if (Schema::hasColumn('orders', 'delivery_address_id')) {
                $table->dropConstrainedForeignId('delivery_address_id');
            }

            if (Schema::hasColumn('orders', 'customer_phone')) {
                $table->dropColumn('customer_phone');
            }
        });
    }
};
