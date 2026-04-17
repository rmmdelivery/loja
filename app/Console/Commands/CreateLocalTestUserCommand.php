<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateLocalTestUserCommand extends Command
{
    protected $signature = 'local:create-test-user
                            {--name= : Nome do usuario}
                            {--email= : Email do usuario}
                            {--password= : Senha em texto puro}
                            {--role=gerente : Papel do usuario (cliente, adm, gerente, desenvolvedor)}
                            {--organization=loja : Slug da organizacao}
                            {--unit=matriz : Slug da unidade}
                            {--verified : Marca email como verificado}';

    protected $description = 'Cria ou atualiza um usuario local de teste vinculado a uma organizacao e unidade';

    public function handle(): int
    {
        $email = trim((string) $this->option('email'));
        $password = (string) $this->option('password');
        $role = trim((string) $this->option('role'));
        $organizationSlug = trim((string) $this->option('organization'));
        $unitSlug = trim((string) $this->option('unit'));

        if ($email === '' || $password === '') {
            $this->error('Informe email e password.');

            return self::FAILURE;
        }

        if (! in_array($role, [
            User::ROLE_CLIENTE,
            User::ROLE_ADM,
            User::ROLE_GERENTE,
            User::ROLE_DESENVOLVEDOR,
        ], true)) {
            $this->error('Role invalida. Use cliente, adm, gerente ou desenvolvedor.');

            return self::FAILURE;
        }

        $organization = Organization::query()->bySlug($organizationSlug)->first();

        if (! $organization) {
            $this->error(sprintf('Organizacao "%s" nao encontrada.', $organizationSlug));

            return self::FAILURE;
        }

        $unit = Unit::query()
            ->where('organization_id', $organization->id)
            ->bySlug($unitSlug)
            ->first();

        if (! $unit) {
            $this->error(sprintf('Unidade "%s" nao encontrada na organizacao "%s".', $unitSlug, $organizationSlug));

            return self::FAILURE;
        }

        $name = trim((string) $this->option('name'));
        $name = $name !== '' ? $name : 'Usuario Teste ' . ucfirst($role);

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill([
            'name' => $name,
            'password' => Hash::make($password),
            'role' => $role,
            'organization_id' => $organization->id,
            'unit_id' => $unit->id,
        ]);

        if ($this->option('verified')) {
            $user->email_verified_at = now();
        }

        $user->save();

        $this->info(sprintf(
            'Usuario pronto: %s | role=%s | organization=%s | unit=%s',
            $user->email,
            $user->role,
            $organization->slug,
            $unit->slug,
        ));

        return self::SUCCESS;
    }
}
