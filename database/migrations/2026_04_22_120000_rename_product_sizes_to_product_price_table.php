<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_sizes') && !Schema::hasTable('product_price')) {
            Schema::rename('product_sizes', 'product_price');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_price') && !Schema::hasTable('product_sizes')) {
            Schema::rename('product_price', 'product_sizes');
        }
    }
};
