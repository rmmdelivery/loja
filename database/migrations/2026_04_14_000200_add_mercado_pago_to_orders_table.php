<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'mercado_pago_payment_id')) {
                $table->string('mercado_pago_payment_id')->nullable()->after('pix_payload');
                $table->comment('ID do payment criado no Mercado Pago');
            }
            if (!Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method')->default('pix')->after('mercado_pago_payment_id');
                $table->comment('Método de pagamento: pix, credit_card, etc');
            }
            if (!Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status')->default('pending')->after('payment_method');
                $table->comment('Status do payment no Mercado Pago');
            }
            if (!Schema::hasColumn('orders', 'payment_confirmed_at')) {
                $table->timestamp('payment_confirmed_at')->nullable()->after('payment_status');
                $table->comment('Quando o pagamento foi confirmado');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'mercado_pago_payment_id',
                'payment_method',
                'payment_status',
                'payment_confirmed_at',
            ]);
        });
    }
};
