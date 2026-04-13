<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_headquarters')->default(false);
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('performed_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->unique(['organization_id', 'slug']);
            $table->index(['organization_id', 'active']);
            $table->index('is_headquarters');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
