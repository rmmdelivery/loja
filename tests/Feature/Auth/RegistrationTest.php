<?php

use App\Models\Organization;
use App\Models\Unit;

test('registration screen can be rendered', function () {
    /** @var \Tests\TestCase $this */
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    /** @var \Tests\TestCase $this */
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'cpf_cnpj' => '529.982.247-25',
        'password' => 'password',
        'password_confirmation' => 'password',
        'organization_name' => 'Test Organization',
        'organization_slug' => 'test-org',
    ]);

    $response->assertStatus(302);

    // O controller chama Auth::login() antes do redirect — usuário deve estar autenticado
    $this->assertAuthenticated();

    // Usuário persistido no banco
    $this->assertDatabaseHas('users', ['email' => 'test@example.com']);

    // O slug da org vai para units.slug da unidade HQ
    $this->assertDatabaseHas('units', [
        'slug'             => 'test-org',
        'is_headquarters'  => 1,
    ]);

    // Verificar que o usuário foi criado com organização, role e ownership corretos
    $user = \App\Models\User::query()->where('email', 'test@example.com')->first();
    expect($user)->not->toBeNull();
    $this->assertNotNull($user->organization_id);
    $this->assertNotNull($user->unit_id);
    $this->assertSame(\App\Models\User::ROLE_GERENTE, $user->role);
    $this->assertTrue((bool) $user->is_owner);

    // Redireciona para o subdomínio tenant (auto-login URL)
    $response->assertStatus(302);
    $this->assertStringStartsWith(
        'http://test-org.ebdsystems.lvh.me',
        $response->headers->get('Location') ?? ''
    );
});

test('organization slug availability endpoint returns available for free slug', function () {
    /** @var \Tests\TestCase $this */
    $response = $this->get('/register/slug-availability?organization_slug=minha-loja-nova');

    $response
        ->assertOk()
        ->assertJson([
            'available' => true,
            'slug' => 'minha-loja-nova',
        ]);
});

test('organization slug availability endpoint returns unavailable for existing slug', function () {
    /** @var \Tests\TestCase $this */
    $organization = Organization::create([
        'name' => 'Loja Existente',
        'active' => true,
    ]);

    Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'slug-existente',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $response = $this->get('/register/slug-availability?organization_slug=slug-existente');

    $response
        ->assertOk()
        ->assertJson([
            'available' => false,
            'slug' => 'slug-existente',
            'message' => 'Este slug já está em uso.',
        ]);
});

test('organization slug availability endpoint validates invalid slug', function () {
    /** @var \Tests\TestCase $this */
    $response = $this->get('/register/slug-availability?organization_slug=Slug Invalida!');

    $response
        ->assertOk()
        ->assertJson([
            'available' => false,
            'slug' => 'slug invalida!',
            'message' => 'Use apenas letras minúsculas, números e hífens.',
        ]);
});
