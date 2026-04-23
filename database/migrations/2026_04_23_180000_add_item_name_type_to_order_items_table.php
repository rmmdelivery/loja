<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'item_name')) {
                $table->string('item_name')->nullable()->after('product_id');
            }
            if (! Schema::hasColumn('order_items', 'item_type')) {
                $table->string('item_type')->nullable()->after('item_name');
            }
            if (! Schema::hasColumn('order_items', 'size_label')) {
                $table->string('size_label')->nullable()->after('item_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['item_name', 'item_type', 'size_label']);
        });
    }
};
