<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;

function createTenantForRoleTests(string $slug): array
{
    $org = Organization::create([
        'name' => 'Tenant ' . strtoupper($slug),
        'slug' => $slug,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    return [$org, $unit];
}

test('admin cannot access users management and reports', function () {
    /** @var \Tests\TestCase $this */
    [$org, $unit] = createTenantForRoleTests('role-admin-blocked');

    $admin = User::factory()->create([
        'role' => User::ROLE_ADM,
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);
    /** @var \App\Models\User $admin */

    $this->actingAs($admin)
        ->get('http://role-admin-blocked_matriz.edbsystem.lvh.me:8000/gerente/usuarios')
        ->assertForbidden();

    $this->actingAs($admin)
        ->get('http://role-admin-blocked_matriz.edbsystem.lvh.me:8000/gerente/relatorios')
        ->assertForbidden();
});

test('admin can access remaining manager operations such as orders', function () {
    /** @var \Tests\TestCase $this */
    [$org, $unit] = createTenantForRoleTests('role-admin-allowed');

    $admin = User::factory()->create([
        'role' => User::ROLE_ADM,
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);
    /** @var \App\Models\User $admin */

    $this->actingAs($admin)
        ->get('http://role-admin-allowed_matriz.edbsystem.lvh.me:8000/gerente/pedidos')
        ->assertOk();
});
