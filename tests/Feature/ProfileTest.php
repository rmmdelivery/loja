<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;

function expectedPostDeactivationRedirectUrl(): string
{
    $scheme = (string) config('tenancy.schemes.development', 'http');
    $domain = (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
    $port = config('tenancy.ports.development');
    $portSuffix = ! empty($port) ? ":{$port}" : '';

    return rtrim("{$scheme}://{$domain}{$portSuffix}", '/') . '/';
}

test('profile page is displayed', function () {
    $user = User::factory()->create();
    /** @var User $user */

    $response = actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();
    /** @var User $user */

    $response = actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();
    /** @var User $user */

    $response = actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can deactivate their account', function () {
    $user = User::factory()->create();
    /** @var User $user */

    $response = actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
            'confirm_mercado_pago_disconnected' => '1',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(expectedPostDeactivationRedirectUrl());

    assertGuest();
    $this->assertFalse((bool) $user->fresh()?->active);
    $this->assertNotNull($user->fresh()?->deactivated_at);
});

test('correct password must be provided to deactivate account', function () {
    $user = User::factory()->create();
    /** @var User $user */

    $response = actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
            'confirm_mercado_pago_disconnected' => '1',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
    $this->assertTrue((bool) $user->fresh()?->active);
});

test('mercado pago must be disconnected before tenant account deactivation', function () {
    $organization = Organization::query()->create([
        'name'   => 'Loja Teste',
        'active' => true,
    ]);

    $unit = Unit::query()->create([
        'organization_id' => $organization->id,
        'name'            => 'Matriz',
        'slug'            => 'loja-teste',
        'is_headquarters' => true,
        'active'          => true,
    ]);

    \App\Models\MercadoPagoAccount::create([
        'organization_id' => $organization->id,
        'unit_id'         => null,
        'receiving_mode'  => \App\Models\MercadoPagoAccount::MODE_ORGANIZATION,
        'access_token'    => 'token-fake',
        'mp_user_id'      => '123',
        'connected_at'    => now(),
    ]);

    $user = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $user */

    $response = actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'password',
            'confirm_mercado_pago_disconnected' => '1',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'mercado_pago')
        ->assertRedirect('/profile');

    $this->assertTrue((bool) $user->fresh()?->active);
});

test('mercado pago confirmation flag is required to deactivate account', function () {
    $user = User::factory()->create();
    /** @var User $user */

    $response = actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'confirm_mercado_pago_disconnected')
        ->assertRedirect('/profile');

    $this->assertTrue((bool) $user->fresh()?->active);
});

test('deactivating cliente account keeps tenant active', function () {
    $organization = Organization::query()->create([
        'name' => 'Loja Cliente',
        'slug' => 'loja-cliente',
        'active' => true,
    ]);

    $unit = Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'loja-cliente',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $user = User::factory()->create([
        'role' => User::ROLE_CLIENTE,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $user */

    actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
            'confirm_mercado_pago_disconnected' => '1',
        ])
        ->assertRedirect(expectedPostDeactivationRedirectUrl());

    $this->assertFalse((bool) $user->fresh()?->active);
    $this->assertTrue((bool) $organization->fresh()?->active);
    $this->assertTrue((bool) $unit->fresh()?->active);
});

test('deactivating gerente account also deactivates organization and units', function () {
    $organization = Organization::query()->create([
        'name' => 'Loja Gerente',
        'slug' => 'loja-gerente',
        'active' => true,
    ]);

    $headquarters = Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'loja-gerente',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $branch = Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Filial',
        'slug' => 'loja-gerente-filial',
        'is_headquarters' => false,
        'active' => true,
    ]);

    $user = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'organization_id' => $organization->id,
        'unit_id' => $headquarters->id,
    ]);
    /** @var User $user */

    actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
            'confirm_mercado_pago_disconnected' => '1',
        ])
        ->assertRedirect(expectedPostDeactivationRedirectUrl());

    $this->assertFalse((bool) $user->fresh()?->active);
    $this->assertFalse((bool) $organization->fresh()?->active);
    $this->assertFalse((bool) $headquarters->fresh()?->active);
    $this->assertFalse((bool) $branch->fresh()?->active);
    $this->assertNotNull($organization->fresh()?->deactivated_at);
});
