<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserRegistrationWithOrganizationService
{
    /**
     * Registra um novo usuário criando sua própria organização e unit (headquarters).
     *
     * @param array{name: string, email: string, cpf_cnpj: string, password: string, organization_name: string, organization_slug: string} $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            // 1. Criar organização
            $organization = Organization::create([
                'name' => $data['organization_name'],
                'slug' => $data['organization_slug'],
                'active' => true,
                'performed_by_user_id' => null, // Será populado depois de criar o usuário
            ]);

            // 2. Criar unit headquarters para a organização
            $unit = Unit::create([
                'organization_id' => $organization->id,
                'name' => 'Matriz',
                'slug' => $data['organization_slug'],
                'is_headquarters' => true,
                'active' => true,
                'performed_by_user_id' => null,
            ]);

            // 3. Criar usuário e associar à organização e unit
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'cpf_cnpj' => $data['cpf_cnpj'],
                'password' => Hash::make($data['password']),
                'organization_id' => $organization->id,
                'unit_id' => $unit->id,
                'role' => 'gerente', // Dono da organização nasce como gerente
            ]);

            // Dono da organização precisa acessar áreas protegidas no primeiro login.
            $user->forceFill(['email_verified_at' => now()])->save();

            // 4. Atualizar performed_by_user_id na organização para auditoria
            $organization->update(['performed_by_user_id' => $user->id]);
            $unit->update(['performed_by_user_id' => $user->id]);

            return $user;
        });
    }
}
