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
        'slug' => $slug,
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
        ->get('http://role-admin-blocked.ebdsystems.lvh.me:8000/gerente/usuarios')
        ->assertForbidden();

    $this->actingAs($admin)
        ->get('http://role-admin-blocked.ebdsystems.lvh.me:8000/gerente/relatorios')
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
        ->get('http://role-admin-allowed.ebdsystems.lvh.me:8000/gerente/pedidos')
        ->assertOk();
});

test('producao can access dashboard but cannot access manager orders and users', function () {
    /** @var \Tests\TestCase $this */
    [$org, $unit] = createTenantForRoleTests('role-producao-dashboard-only');

    $producao = User::factory()->create([
        'role' => 'producao',
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);
    /** @var \App\Models\User $producao */

    $this->actingAs($producao)
        ->get('http://role-producao-dashboard-only.ebdsystems.lvh.me:8000/dashboard')
        ->assertOk();

    $this->actingAs($producao)
        ->get('http://role-producao-dashboard-only.ebdsystems.lvh.me:8000/gerente/pedidos')
        ->assertForbidden();

    $this->actingAs($producao)
        ->get('http://role-producao-dashboard-only.ebdsystems.lvh.me:8000/gerente/usuarios')
        ->assertForbidden();
});
