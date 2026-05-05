<?php

use App\Models\User;
use function Pest\Laravel\get;

uses(Tests\TestCase::class);

it('expira sessao por inatividade e guarda retorno para pagina nao-dashboard', function () {
    config()->set('session.inactivity_timeout', 10);

    $user = User::factory()->create([
        'password' => bcrypt('password'),
        'role' => User::ROLE_CLIENTE,
    ]);

    $response = $this
        ->withSession([
            'session_last_activity_at' => now()->subMinutes(11)->getTimestamp(),
        ])
        ->actingAs($user)
        ->get('/profile');

    $response->assertRedirect('/login');
    $response->assertSessionHas('url.intended', fn(string $value): bool => str_ends_with($value, '/profile'));
    $this->assertGuest();
});

it('nao guarda dashboard como retorno apos expirar por inatividade', function () {
    config()->set('session.inactivity_timeout', 10);

    $user = User::factory()->create([
        'password' => bcrypt('password'),
        'role' => User::ROLE_ADM,
    ]);

    $response = $this
        ->withSession([
            'session_last_activity_at' => now()->subMinutes(11)->getTimestamp(),
        ])
        ->actingAs($user)
        ->get('/dashboard');

    $response->assertRedirect('/login');
    $response->assertSessionMissing('url.intended');
    $response->assertSessionHas('session_expired_skip_dashboard', true);
    $this->assertGuest();
});

it('ao relogar apos expirar na dashboard ignora retorno para dashboard', function () {
    $user = User::factory()->create([
        'password' => bcrypt('password'),
        'role' => User::ROLE_ADM,
    ]);

    $response = $this
        ->withSession([
            'session_expired_skip_dashboard' => true,
        ])
        ->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

    $response->assertRedirect('/');
});
