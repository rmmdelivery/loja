<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('active')->default(true)->after('remember_token');
            $table->timestamp('deactivated_at')->nullable()->after('active');
            $table->index('active');
            $table->index('deactivated_at');
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->timestamp('deactivated_at')->nullable()->after('active');
            $table->timestamp('slug_released_at')->nullable()->after('deactivated_at');
            $table->index('deactivated_at');
            $table->index('slug_released_at');
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->timestamp('deactivated_at')->nullable()->after('active');
            $table->timestamp('slug_released_at')->nullable()->after('deactivated_at');
            $table->index('deactivated_at');
            $table->index('slug_released_at');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table): void {
            $table->dropIndex(['deactivated_at']);
            $table->dropIndex(['slug_released_at']);
            $table->dropColumn(['deactivated_at', 'slug_released_at']);
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropIndex(['deactivated_at']);
            $table->dropIndex(['slug_released_at']);
            $table->dropColumn(['deactivated_at', 'slug_released_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['active']);
            $table->dropIndex(['deactivated_at']);
            $table->dropColumn(['active', 'deactivated_at']);
        });
    }
};
