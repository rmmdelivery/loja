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

    $this->assertGuest();

    // Verificar que a organização foi criada com o slug correto
    $this->assertDatabaseHas('organizations', [
        'slug' => 'test-org',
        'name' => 'Test Organization',
    ]);

    // Verificar que o usuário foi criado com a organização
    $user = \App\Models\User::query()->where('email', 'test@example.com')->first();
    expect($user)->not->toBeNull();
    $this->assertNotNull($user->organization_id);
    $this->assertNotNull($user->unit_id);

    // Em ambiente local, o login usa domínio único de desenvolvimento com porta configurada.
    $response->assertRedirect('http://test-org.ebdsystems.lvh.me/login');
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
        'slug' => 'slug-existente',
        'active' => true,
    ]);

    Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz-existente',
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
