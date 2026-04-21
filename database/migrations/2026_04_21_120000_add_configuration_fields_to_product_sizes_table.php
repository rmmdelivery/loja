<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_sizes', function (Blueprint $table): void {
            $table->unsignedSmallInteger('slice_count')->nullable()->after('slug');
            $table->decimal('diameter_cm', 6, 2)->nullable()->after('slice_count');
            $table->unsignedSmallInteger('flavors_allowed')->nullable()->after('diameter_cm');
        });
    }

    public function down(): void
    {
        Schema::table('product_sizes', function (Blueprint $table): void {
            $table->dropColumn(['slice_count', 'diameter_cm', 'flavors_allowed']);
        });
    }
};
