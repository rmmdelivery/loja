<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            if (Schema::hasColumn('pizza_size_templates', 'diameter_cm')) {
                $table->dropColumn('diameter_cm');
            }
            if (Schema::hasColumn('pizza_size_templates', 'type')) {
                $table->dropColumn('type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pizza_size_templates', function (Blueprint $table): void {
            if (! Schema::hasColumn('pizza_size_templates', 'diameter_cm')) {
                $table->decimal('diameter_cm', 6, 2)->nullable()->after('slice_count');
            }
            if (! Schema::hasColumn('pizza_size_templates', 'type')) {
                $table->string('type', 30)->nullable()->after('catalog_class_id');
            }
        });
    }
};
