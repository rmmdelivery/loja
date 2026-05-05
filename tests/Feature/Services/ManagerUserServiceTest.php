<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use App\Services\ManagerUserService;

it('updates user role when rules allow', function () {
    $service = app(ManagerUserService::class);

    $actor = User::factory()->create(['role' => User::ROLE_GERENTE]);
    $target = User::factory()->create([
        'role' => User::ROLE_CLIENTE,
        'organization_id' => (int) $actor->organization_id,
        'unit_id' => (int) $actor->unit_id,
    ]);

    $service->updateRole(
        $actor,
        $target,
        User::ROLE_ADM,
        (int) $actor->organization_id,
        (int) $actor->unit_id
    );

    expect($target->fresh()->role)->toBe(User::ROLE_ADM);
});

it('blocks self downgrade for manager actor', function () {
    $service = app(ManagerUserService::class);

    $actor = User::factory()->create(['role' => User::ROLE_GERENTE]);

    expect(fn() => $service->updateRole(
        $actor,
        $actor,
        User::ROLE_CLIENTE,
        (int) $actor->organization_id,
        (int) $actor->unit_id
    ))
        ->toThrow(\DomainException::class, 'Voce nao pode remover seu proprio papel de gerente.');
});

it('blocks removing last manager role', function () {
    $service = app(ManagerUserService::class);

    $actor = User::factory()->create(['role' => User::ROLE_ADM]);
    $onlyManager = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'organization_id' => (int) $actor->organization_id,
        'unit_id' => (int) $actor->unit_id,
    ]);

    expect(fn() => $service->updateRole(
        $actor,
        $onlyManager,
        User::ROLE_CLIENTE,
        (int) $actor->organization_id,
        (int) $actor->unit_id
    ))
        ->toThrow(\DomainException::class, 'Deve existir pelo menos um gerente na unidade.');
});

it('creates internal user as client in actor tenant', function () {
    $service = app(ManagerUserService::class);

    $organization = Organization::create([
        'name' => 'Tenant Interno',
        'slug' => 'tenant-interno',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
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
        'unit_id' => $unit->id,
    ]);

    $created = $service->createInternalAdmin($actor, [
        'name' => 'Interno ADM',
        'email' => 'interno-adm@example.com',
        'password' => 'secret123',
    ], (int) $organization->id, (int) $unit->id);

    expect($created->role)->toBe(User::ROLE_CLIENTE)
        ->and($created->active)->toBeFalse()
        ->and($created->deactivated_at)->not->toBeNull()
        ->and($created->organization_id)->toBe($organization->id)
        ->and($created->unit_id)->toBe($unit->id);
});

it('blocks owner role edits', function () {
    $service = app(ManagerUserService::class);

    $actor = User::factory()->create(['role' => User::ROLE_GERENTE]);
    $owner = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'is_owner' => true,
        'organization_id' => (int) $actor->organization_id,
        'unit_id' => (int) $actor->unit_id,
    ]);

    expect(fn() => $service->updateRole(
        $actor,
        $owner,
        User::ROLE_ADM,
        (int) $actor->organization_id,
        (int) $actor->unit_id
    ))
        ->toThrow(\DomainException::class, 'Usuario owner nao pode ser editado por esta tela. Alteracoes apenas via banco de dados.');
});

it('blocks owner deletion', function () {
    $service = app(ManagerUserService::class);

    $actor = User::factory()->create(['role' => User::ROLE_GERENTE]);
    $owner = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'is_owner' => true,
        'organization_id' => (int) $actor->organization_id,
        'unit_id' => (int) $actor->unit_id,
    ]);

    expect(fn() => $service->deleteUser(
        $actor,
        $owner,
        (int) $actor->organization_id,
        (int) $actor->unit_id
    ))
        ->toThrow(\DomainException::class, 'Usuario owner nao pode ser excluido por esta tela. Alteracoes apenas via banco de dados.');
});
