<?php

namespace App\Services;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ManagerUnitService
{
    public function listBranches(User $actor): Collection
    {
        return Unit::query()
            ->where('organization_id', $actor->organization_id)
            ->where('is_headquarters', false)
            ->orderBy('name')
            ->get();
    }

    /**
     * @param array{unit_name:string,unit_slug:string} $data
     */
    public function createBranch(User $actor, array $data): Unit
    {
        return Unit::query()->create([
            'organization_id' => $actor->organization_id,
            'name' => trim($data['unit_name']),
            'slug' => Str::lower(trim($data['unit_slug'])),
            'is_headquarters' => false,
            'active' => true,
            'performed_by_user_id' => $actor->id,
        ]);
    }
}
