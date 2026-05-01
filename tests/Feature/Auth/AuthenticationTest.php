<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;

test('login screen can be rendered', function () {
    /** @var \Tests\TestCase $this */
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    /** @var \Tests\TestCase $this */
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/');
});

test('users can authenticate using cpf and password', function () {
    /** @var \Tests\TestCase $this */
    $user = User::factory()->create([
        'cpf_cnpj' => '52998224725',
    ]);

    $response = $this->post('/login', [
        'email' => '529.982.247-25',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/');
});

test('users can not authenticate using cnpj and password', function () {
    /** @var \Tests\TestCase $this */
    $user = User::factory()->create([
        'cpf_cnpj' => '04252011000110',
    ]);

    $this->post('/login', [
        'email' => '04.252.011/0001-10',
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    /** @var \Tests\TestCase $this */
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('inactive users can not authenticate using email', function () {
    /** @var \Tests\TestCase $this */
    $user = User::factory()->create([
        'active' => false,
        'deactivated_at' => now()->subDay(),
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('inactive users can not authenticate using cpf', function () {
    /** @var \Tests\TestCase $this */
    $user = User::factory()->create([
        'cpf_cnpj' => '52998224725',
        'active' => false,
        'deactivated_at' => now()->subDay(),
    ]);

    $response = $this->post('/login', [
        'email' => '529.982.247-25',
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('users can logout', function () {
    /** @var \Tests\TestCase $this */
    $org = Organization::create([
        'name' => 'Org Logout',
        'slug' => 'org-logout',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'pizza-logout',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $user = User::factory()->create([
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);
    /** @var \App\Models\User $user */

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('http://pizza-logout.ebdsystems.com');
});

test('users can authenticate within tenant host using slug + email + password', function () {
    /** @var \Tests\TestCase $this */
    $org = Organization::create([
        'name' => 'Pizza',
        'slug' => 'pizza',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'pizza',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $user = User::factory()->create([
        'email' => 'tenant@example.com',
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $response = $this
        ->post('http://pizza.ebdsystems.lvh.me:8000/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/');
});

test('users can not authenticate in a different tenant host', function () {
    /** @var \Tests\TestCase $this */
    $orgA = Organization::create([
        'name' => 'Pizza A',
        'slug' => 'pizza-a',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unitA = Unit::create([
        'organization_id' => $orgA->id,
        'name' => 'Matriz',
        'slug' => 'pizza-a',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $orgB = Organization::create([
        'name' => 'Pizza B',
        'slug' => 'pizza-b',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    Unit::create([
        'organization_id' => $orgB->id,
        'name' => 'Matriz',
        'slug' => 'pizza-b',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $user = User::factory()->create([
        'email' => 'cross-tenant@example.com',
        'organization_id' => $orgA->id,
        'unit_id' => $unitA->id,
    ]);

    $response = $this
        ->post('http://pizza-b.ebdsystems.lvh.me:8000/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('inactive tenant users can not authenticate within tenant host', function () {
    /** @var \Tests\TestCase $this */
    $org = Organization::create([
        'name' => 'Pizza Inativa',
        'slug' => 'pizza-inativa',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'pizza-inativa',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $user = User::factory()->create([
        'email' => 'tenant-inativo@example.com',
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
        'active' => false,
        'deactivated_at' => now()->subDays(2),
    ]);

    $response = $this->post('http://pizza-inativa.ebdsystems.lvh.me:8000/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('manager from headquarters can authenticate in branch host of same organization', function () {
    /** @var \Tests\TestCase $this */
    $org = Organization::create([
        'name' => 'Pizza C',
        'slug' => 'pizza-c',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $headquarters = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'pizza-c',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    Unit::create([
        'organization_id' => $org->id,
        'name' => 'Tatuquara',
        'slug' => 'tatuquara',
        'is_headquarters' => false,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $manager = User::factory()->create([
        'email' => 'manager-org@example.com',
        'role' => User::ROLE_GERENTE,
        'organization_id' => $org->id,
        'unit_id' => $headquarters->id,
    ]);

    $response = $this
        ->post('http://tatuquara.ebdsystems.lvh.me:8000/login', [
            'email' => $manager->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticatedAs($manager);
    $response->assertRedirect('http://pizza-c.ebdsystems.lvh.me/dashboard');
});

test('admin from headquarters can authenticate in branch host of same organization', function () {
    /** @var \Tests\TestCase $this */
    $org = Organization::create([
        'name' => 'Pizza D',
        'slug' => 'pizza-d',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $headquarters = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'pizza-d',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    Unit::create([
        'organization_id' => $org->id,
        'name' => 'Pompeia',
        'slug' => 'pompeia',
        'is_headquarters' => false,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $admin = User::factory()->create([
        'email' => 'admin-org@example.com',
        'role' => User::ROLE_ADM,
        'organization_id' => $org->id,
        'unit_id' => $headquarters->id,
    ]);

    $response = $this
        ->post('http://pompeia.ebdsystems.lvh.me:8000/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect('http://pizza-d.ebdsystems.lvh.me/dashboard');
});

test('tenant user can authenticate from the base domain without redirecting to the unit slug', function () {
    /** @var \Tests\TestCase $this */
    $baseDomain = (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');

    $org = Organization::create([
        'name' => 'Pizza Base',
        'slug' => 'pizza-base',
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $unit = Unit::create([
        'organization_id' => $org->id,
        'name' => 'Matriz',
        'slug' => 'pizza-base',
        'is_headquarters' => true,
        'active' => true,
        'performed_by_user_id' => null,
    ]);

    $admin = User::factory()->create([
        'email' => 'base-domain-admin@example.com',
        'cpf_cnpj' => '52998224725',
        'role' => User::ROLE_ADM,
        'organization_id' => $org->id,
        'unit_id' => $unit->id,
    ]);

    $response = $this->post("http://{$baseDomain}/login", [
        'email' => '529.982.247-25',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect('/dashboard');

    $this->get("http://{$baseDomain}/dashboard")->assertOk();
});

test('developer login can not hijack an existing non-developer account with same email', function () {
    /** @var \Tests\TestCase $this */
    config()->set('auth.developer_login.enabled', true);
    config()->set('auth.developer_login.email', 'collision@example.com');
    config()->set('auth.developer_login.password', 'dev-secret');
    config()->set('auth.developer_login.name', 'Dev User');

    $user = User::factory()->create([
        'email' => 'collision@example.com',
        'role' => User::ROLE_CLIENTE,
    ]);

    $response = $this->post('/login', [
        'email' => 'collision@example.com',
        'password' => 'dev-secret',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();

    $user->refresh();
    $this->assertSame(User::ROLE_CLIENTE, $user->role);
});
