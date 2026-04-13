<?php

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
    $response->assertRedirect('http://test-org_matriz.edbsystem.lvh.me/login');
});
