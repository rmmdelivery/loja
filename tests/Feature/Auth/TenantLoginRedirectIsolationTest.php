<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use function Pest\Laravel\post;

it('ignores stale intended url from another tenant host after login', function () {
    /** @var \Tests\TestCase $this */
    $org = Organization::create([
        'name' => 'Nova Loja',
        'slug' => 'nova-loja',
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $user = User::factory()->create([
        'email' => 'admin@novaloja.com',
        'password' => bcrypt('password'),
        'role' => 'adm',
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $response = $this
        ->withSession(['url.intended' => 'https://slug-antiga.ebdsystems.com/dashboard'])
        ->post('http://nova-loja_matriz.edbsystem.lvh.me/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/dashboard');
});

it('allows login from a stale tenant host and redirects to the current tenant slug', function () {
    /** @var \Tests\TestCase $this */
    $org = Organization::create([
        'name' => 'Loja Atual',
        'slug' => 'loja-atual',
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $user = User::factory()->create([
        'email' => 'staff@lojaatual.com',
        'password' => bcrypt('password'),
        'role' => 'adm',
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $response = $this->post('http://slug-antiga_matriz.edbsystem.lvh.me/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('http://loja-atual_matriz.edbsystem.lvh.me/dashboard');
});
