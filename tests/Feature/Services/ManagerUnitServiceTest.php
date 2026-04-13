<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use App\Services\ManagerUnitService;

it('creates branch unit in actor organization', function () {
    $service = app(ManagerUnitService::class);

    $organization = Organization::create([
        'name' => 'Org Filiais',
        'slug' => 'org-filiais',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $headquarters = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $actor = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'organization_id' => $organization->id,
        'unit_id' => $headquarters->id,
    ]);

    $branch = $service->createBranch($actor, [
        'unit_name' => 'Filial Centro',
        'unit_slug' => 'centro',
    ]);

    expect($branch->organization_id)->toBe($organization->id)
        ->and($branch->name)->toBe('Filial Centro')
        ->and($branch->slug)->toBe('centro')
        ->and($branch->is_headquarters)->toBeFalse()
        ->and($branch->active)->toBeTrue()
        ->and($branch->performed_by_user_id)->toBe($actor->id);
});
