<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_trial_blocks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('first_user_cpf_cnpj', 20);
            $table->string('first_user_email', 255);
            $table->string('cep', 9)->nullable();
            $table->string('logradouro', 255)->nullable();
            $table->string('numero', 50)->nullable();
            $table->string('bairro', 120)->nullable();
            $table->string('cidade', 120)->nullable();
            $table->string('estado', 2)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('reason', 120)->default('account_cancelled');
            $table->timestamp('blocked_at');
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            $table->foreign('unit_id')->references('id')->on('units')->cascadeOnDelete();
            $table->unique('first_user_cpf_cnpj', 'org_trial_blocks_first_user_cpf_unique');
            $table->index('first_user_email', 'org_trial_blocks_first_user_email_idx');
            $table->index(['latitude', 'longitude'], 'org_trial_blocks_lat_lng_idx');
            $table->index('blocked_at', 'org_trial_blocks_blocked_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_trial_blocks');
    }
};
