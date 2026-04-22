<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            $table->integer('slice_count')->nullable()->change();
            $table->decimal('diameter_cm', 5, 2)->nullable()->change();
            $table->integer('flavors_allowed')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            $table->integer('slice_count')->nullable(false)->change();
            $table->decimal('diameter_cm', 5, 2)->nullable(false)->change();
            $table->integer('flavors_allowed')->nullable(false)->change();
        });
    }
};
