<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('user can update password on first access and clear must_change_password', function () {
    /** @var \Tests\TestCase $this */
    $user = User::factory()->create([
        'cpf_cnpj' => '52998224725',
        'password' => Hash::make('52998224725'),
        'must_change_password' => true,
    ]);
    /** @var \App\Models\User $user */

    $response = $this->actingAs($user)->post(route('first-access.password.update'), [
        'password' => 'NovaSenha123',
        'password_confirmation' => 'NovaSenha123',
    ]);

    $response->assertRedirect();

    $user->refresh();
    expect($user->must_change_password)->toBeFalse();
    expect(Hash::check('NovaSenha123', (string) $user->password))->toBeTrue();
});

test('user without first-access flag does not update password', function () {
    /** @var \Tests\TestCase $this */
    $user = User::factory()->create([
        'cpf_cnpj' => '52998224725',
        'password' => Hash::make('SenhaAtual123'),
        'must_change_password' => false,
    ]);
    /** @var \App\Models\User $user */

    $this->actingAs($user)->post(route('first-access.password.update'), [
        'password' => 'OutraSenha123',
        'password_confirmation' => 'OutraSenha123',
    ]);

    $user->refresh();
    expect(Hash::check('SenhaAtual123', (string) $user->password))->toBeTrue();
});
