<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'pix_payload')) {
                $table->dropColumn('pix_payload');
            }

            if (Schema::hasColumn('orders', 'pix_txid')) {
                $table->dropColumn('pix_txid');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'pix_txid')) {
                $table->string('pix_txid', 35)->nullable();
            }

            if (! Schema::hasColumn('orders', 'pix_payload')) {
                $table->text('pix_payload')->nullable();
            }
        });
    }
};