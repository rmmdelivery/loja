<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            $table->string('type', 30)->nullable()->after('catalog_class_id');
        });
    }

    public function down(): void
    {
        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            $table->dropColumn('type');
        });
    }
};
