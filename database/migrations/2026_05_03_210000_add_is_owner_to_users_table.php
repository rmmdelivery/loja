<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_owner')->default(false)->after('role');
        });

        DB::table('users')->update(['is_owner' => false]);

        if (Schema::hasColumn('organizations', 'owner_user_id')) {
            $ownerIds = DB::table('organizations')
                ->whereNotNull('owner_user_id')
                ->pluck('owner_user_id')
                ->map(fn($id) => (int) $id)
                ->filter(fn(int $id): bool => $id > 0)
                ->values()
                ->all();

            if ($ownerIds !== []) {
                DB::table('users')
                    ->whereIn('id', $ownerIds)
                    ->update(['is_owner' => true]);
            }
        }

        $organizationIds = DB::table('users')
            ->whereNotNull('organization_id')
            ->groupBy('organization_id')
            ->pluck('organization_id')
            ->map(fn($id) => (int) $id)
            ->filter(fn(int $id): bool => $id > 0)
            ->values()
            ->all();

        foreach ($organizationIds as $organizationId) {
            $hasOwner = DB::table('users')
                ->where('organization_id', $organizationId)
                ->where('is_owner', true)
                ->exists();

            if ($hasOwner) {
                continue;
            }

            $firstUserId = DB::table('users')
                ->where('organization_id', $organizationId)
                ->orderBy('id')
                ->value('id');

            if ($firstUserId !== null) {
                DB::table('users')
                    ->where('id', (int) $firstUserId)
                    ->update(['is_owner' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_owner');
        });
    }
};
