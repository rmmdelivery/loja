<?php

use App\Models\User;
use App\Services\UserRegistrationService;

it('registers a customer user with hashed password', function () {
    $service = app(UserRegistrationService::class);

    $user = $service->registerCustomer([
        'name' => 'Cliente Novo',
        'email' => 'novo-cliente@example.com',
        'password' => 'segredo123',
    ]);

    expect($user->role)->toBe(User::ROLE_CLIENTE)
        ->and($user->password)->not->toBe('segredo123')
        ->and(password_verify('segredo123', $user->password))->toBeTrue();
});
