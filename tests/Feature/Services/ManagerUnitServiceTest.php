<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use App\Services\ManagerUnitService;

it('creates branch unit in actor organization', function () {
    $service = app(ManagerUnitService::class);

    $organization = Organization::create([
        'name' => 'Org Filiais',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $headquarters = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'slug_customized' => true,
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
        ->and($branch->slug)->toBe('matrizcentro')
        ->and($branch->is_headquarters)->toBeFalse()
        ->and($branch->active)->toBeTrue();

    // Confirmar que a filial está persistida no banco com os campos corretos
    $this->assertDatabaseHas('units', [
        'id'              => $branch->id,
        'organization_id' => $organization->id,
        'slug'            => 'matrizcentro',
        'is_headquarters' => 0,
        'active'          => 1,
    ]);

    // Confirmar que o serviço NÃO cria StoreAddress (não é responsabilidade dele)
    $this->assertDatabaseCount('store_addresses', 0);
});
