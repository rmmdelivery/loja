<?php

namespace App\Services;

use App\Models\MercadoPagoAccount;
use App\Models\Organization;
use App\Models\SaasSetting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserRegistrationWithOrganizationService
{
    public function __construct(private readonly TrialEligibilityService $trialEligibilityService) {}

    /**
     * Registra um novo usuário criando sua própria organização e unit (headquarters).
     *
     * @param array{name: string, email: string, cpf_cnpj?: string|null, password: string, organization_name: string, organization_slug: string} $data
     */
    public function register(array $data): User
    {
        $cpfCnpj = isset($data['cpf_cnpj']) ? (string) $data['cpf_cnpj'] : '';

        $shouldGrantTrial = $this->trialEligibilityService->shouldGrantTrial(
            $cpfCnpj,
            (string) $data['email']
        );

        return DB::transaction(function () use ($data, $shouldGrantTrial, $cpfCnpj): User {
            // 1. Criar organização (sem campos de trial/plano — ficam na unit)
            $organization = Organization::create([
                'name'   => $data['organization_name'],
                'active' => true,
            ]);

            // 2. Criar unit headquarters com dados de trial
            $unit = Unit::create([
                'organization_id'      => $organization->id,
                'name'                 => 'Matriz',
                'slug'                 => $data['organization_slug'],
                'is_headquarters'      => true,
                'active'               => true,
                'trial_starts_at'      => now(),
                'trial_ends_at'        => now()->addDays(Organization::TRIAL_PERIOD_DAYS),
                'trial_revoked_at'     => null,
                'trial_revoked_reason' => null,
                'saas_upsell_steps'    => 0,
            ]);

            if (! $shouldGrantTrial) {
                $unit->forceFill([
                    'trial_ends_at'        => now(),
                    'trial_revoked_at'     => now(),
                    'trial_revoked_reason' => 'trial_previously_used',
                ])->save();
            }

            // 3. Criar SaasSetting da organização
            SaasSetting::create([
                'organization_id'       => $organization->id,
                'commission_percentage' => $shouldGrantTrial ? 0 : Organization::POST_TRIAL_BASE_COMMISSION_PERCENTAGE,
            ]);

            // 4. Criar conta MP padrão (modo org, sem credenciais ainda)
            MercadoPagoAccount::create([
                'organization_id' => $organization->id,
                'receiving_mode'  => MercadoPagoAccount::MODE_ORGANIZATION,
            ]);

            // 5. Criar usuário e associar à organização e unit
            $user = User::create([
                'name'          => $data['name'],
                'email'         => $data['email'],
                'cpf_cnpj'      => $cpfCnpj !== '' ? $cpfCnpj : null,
                'password'      => Hash::make($data['password']),
                'organization_id' => $organization->id,
                'unit_id'       => $unit->id,
                'role'          => 'gerente',
                'is_owner'      => true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            // 6. Definir owner da organização
            $organization->update(['owner_user_id' => $user->id]);

            return $user;
        });
    }
}
