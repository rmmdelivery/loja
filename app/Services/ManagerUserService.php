<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class ManagerUserService
{
    /**
     * @param array{q?: ?string, role?: ?string} $filters
     */
    public function list(array $filters, int $organizationId, int $unitId): LengthAwarePaginator
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $role = (string) ($filters['role'] ?? '');

        return User::query()
            ->tenant($organizationId, $unitId)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($where) use ($search): void {
                    $where->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(
                in_array($role, [User::ROLE_CLIENTE, User::ROLE_ADM, User::ROLE_GERENTE, User::ROLE_PRODUCAO], true),
                fn($query) => $query->where('role', $role)
            )
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();
    }

    public function updateRole(User $actor, User $target, string $newRole, int $organizationId, int $unitId): void
    {
        if ((int) $target->organization_id !== $organizationId || (int) $target->unit_id !== $unitId) {
            throw new DomainException('Usuario fora da unidade atual.');
        }

        if ($newRole === User::ROLE_DESENVOLVEDOR || $target->role === User::ROLE_DESENVOLVEDOR) {
            throw new DomainException('O papel desenvolvedor so pode ser alterado diretamente no banco de dados.');
        }

        if ($actor->id === $target->id && $newRole !== User::ROLE_GERENTE) {
            throw new DomainException('Voce nao pode remover seu proprio papel de gerente.');
        }

        if ($target->role === User::ROLE_GERENTE && $newRole !== User::ROLE_GERENTE) {
            $managerCount = User::query()
                ->tenant($organizationId, $unitId)
                ->where('role', User::ROLE_GERENTE)
                ->count();
            if ($managerCount <= 1) {
                throw new DomainException('Deve existir pelo menos um gerente na unidade.');
            }
        }

        $target->update(['role' => $newRole]);
    }

    /**
     * @param array{name:string,email:string,cpf_cnpj:string} $data
     */
    public function createInternalAdmin(User $actor, array $data, int $organizationId, int $unitId): User
    {
        $cpfCnpj = trim((string) ($data['cpf_cnpj'] ?? ''));

        if ($cpfCnpj === '') {
            $cpfCnpj = preg_replace('/\D+/', '', (string) microtime(true)) ?: (string) now()->timestamp;
        }

        $rawPassword = (string) ($data['password'] ?? $cpfCnpj);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'cpf_cnpj' => $cpfCnpj,
            'password' => Hash::make($rawPassword),
            'must_change_password' => true,
            'role' => User::ROLE_ADM,
            'organization_id' => $organizationId,
            'unit_id' => $unitId,
        ]);

        // Usuário interno deve acessar áreas protegidas imediatamente.
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }
}
