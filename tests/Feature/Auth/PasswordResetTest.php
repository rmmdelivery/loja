<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    /** @var \Tests\TestCase $this */
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    /** @var \Tests\TestCase $this */
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['identifier' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    /** @var \Tests\TestCase $this */
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['identifier' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/' . $notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    /** @var \Tests\TestCase $this */
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['identifier' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('inactive account can be recovered with cpf and receives reset email', function () {
    /** @var \Tests\TestCase $this */
    Notification::fake();

    $user = User::factory()->create([
        'cpf_cnpj' => '12345678909',
        'active' => false,
        'deactivated_at' => now()->subDay(),
    ]);

    $response = $this->post('/forgot-password', ['identifier' => '123.456.789-09']);

    $response->assertSessionHasNoErrors();

    $user->refresh();

    $this->assertTrue((bool) $user->active);
    $this->assertNull($user->deactivated_at);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('forgot password requires a valid identifier format', function () {
    /** @var \Tests\TestCase $this */
    Notification::fake();

    $response = $this->post('/forgot-password', ['identifier' => 'identificador-invalido']);

    $response->assertSessionHasErrors('identifier');
    Notification::assertNothingSent();
});

test('forgot password with unknown cpf does not send email', function () {
    /** @var \Tests\TestCase $this */
    Notification::fake();

    $response = $this->post('/forgot-password', ['identifier' => '529.982.247-25']);

    $response->assertSessionHasErrors('identifier');
    Notification::assertNothingSent();
});

test('recovering inactive gerente also reactivates organization and units', function () {
    /** @var \Tests\TestCase $this */
    Notification::fake();

    $organization = Organization::query()->create([
        'name' => 'Org Recuperacao',
        'slug' => 'org-recuperacao',
        'active' => false,
        'deactivated_at' => now()->subDays(5),
    ]);

    $headquarters = Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'org-recuperacao',
        'is_headquarters' => true,
        'active' => false,
        'deactivated_at' => now()->subDays(5),
    ]);

    $branch = Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Filial',
        'slug' => 'org-recuperacao-filial',
        'is_headquarters' => false,
        'active' => false,
        'deactivated_at' => now()->subDays(5),
    ]);

    $user = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'organization_id' => $organization->id,
        'unit_id' => $headquarters->id,
        'cpf_cnpj' => '12345678909',
        'active' => false,
        'deactivated_at' => now()->subDays(5),
    ]);

    $response = $this->post('/forgot-password', ['identifier' => '123.456.789-09']);

    $response->assertSessionHasNoErrors();

    $user->refresh();
    $organization->refresh();
    $headquarters->refresh();
    $branch->refresh();

    $this->assertTrue((bool) $user->active);
    $this->assertNull($user->deactivated_at);
    $this->assertTrue((bool) $organization->active);
    $this->assertNull($organization->deactivated_at);
    $this->assertTrue((bool) $headquarters->active);
    $this->assertNull($headquarters->deactivated_at);
    $this->assertTrue((bool) $branch->active);
    $this->assertNull($branch->deactivated_at);

    Notification::assertSentTo($user, ResetPassword::class);
});
