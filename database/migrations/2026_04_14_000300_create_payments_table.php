<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('mercado_pago_payment_id')->nullable()->unique();
            $table->string('payment_method')->default('pix'); // pix, credit_card, bank_transfer
            $table->string('status')->default('pending'); // pending, approved, denied, refunded, cancelled
            $table->decimal('amount', 10, 2);
            $table->decimal('platform_fee', 10, 2)->default(0); // comissão da plataforma (1%)
            $table->decimal('mercado_pago_fee', 10, 2)->default(0); // taxa retida pelo Mercado Pago
            $table->decimal('seller_net_amount', 10, 2)->default(0); // valor liquido transferido ao vendedor
            $table->string('payout_recipient_type')->nullable(); // organization ou unit
            $table->unsignedBigInteger('payout_recipient_id')->nullable();
            $table->string('payout_recipient_name')->nullable();
            $table->json('metadata')->nullable(); // dados adicionais do MP
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Índices
            $table->index(['order_id', 'status']);
            $table->index(['organization_id', 'unit_id']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
