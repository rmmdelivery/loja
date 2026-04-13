<?php

use App\Models\Address;
use App\Models\User;
use App\Services\AddressService;

it('creates, lists, updates and deletes address', function () {
    $service = app(AddressService::class);

    $user = User::factory()->create();

    $address = $service->create([
        'user_id' => $user->id,
        'logradouro' => 'Rua A',
        'numero' => '100',
        'complemento' => 'Apto 1',
        'bairro' => 'Centro',
        'cidade' => 'Sao Paulo',
        'estado' => 'SP',
        'cep' => '01000-000',
    ]);

    expect($service->firstByUser($user->id)?->id)->toBe($address->id);

    $list = $service->listByUser($user->id);
    expect($list->total())->toBe(1);

    $service->update($address, [
        'cidade' => 'Campinas',
        'logradouro' => 'Rua B',
        'numero' => '200',
        'complemento' => null,
        'bairro' => 'Bairro Novo',
        'estado' => 'SP',
        'cep' => '13000-000',
        'user_id' => $user->id,
    ]);

    expect($address->fresh()->cidade)->toBe('Campinas');

    $service->delete($address->fresh());
    expect(Address::query()->count())->toBe(0);
});
