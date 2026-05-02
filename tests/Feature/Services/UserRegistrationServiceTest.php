<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use App\Services\UserRegistrationService;

it('registers a customer user with hashed password', function () {
    $service = app(UserRegistrationService::class);

    $organization = Organization::create([
        'name' => 'Org Registro',
        'slug' => 'org-registro',
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz Registro',
        'slug' => 'matriz-registro',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $user = $service->registerCustomer([
        'name' => 'Cliente Novo',
        'email' => 'novo-cliente@example.com',
        'password' => 'segredo123',
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);

    expect($user->role)->toBe(User::ROLE_CLIENTE)
        ->and($user->password)->not->toBe('segredo123')
        ->and(password_verify('segredo123', $user->password))->toBeTrue();
});
