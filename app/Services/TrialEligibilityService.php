<?php

namespace App\Services;

use App\Models\OrganizationTrialBlock;
use Illuminate\Support\Arr;

class TrialEligibilityService
{
    public function shouldGrantTrial(string $cpfCnpj, string $email): bool
    {
        $normalizedCpfCnpj = $this->normalizeCpfCnpj($cpfCnpj);
        $normalizedEmail = $this->normalizeEmail($email);

        return ! OrganizationTrialBlock::query()
            ->where(function ($query) use ($normalizedCpfCnpj, $normalizedEmail): void {
                $query->where('first_user_cpf_cnpj', $normalizedCpfCnpj)
                    ->orWhere('first_user_email', $normalizedEmail);
            })
            ->exists();
    }

    /**
     * @param array{
     * first_user_cpf_cnpj:string,
     * first_user_email:string,
     * organization_id:int,
     * unit_id:int,
     * reason?:string,
     * address?:array{cep?:string,logradouro?:string,numero?:string,bairro?:string,cidade?:string,estado?:string,latitude?:float,longitude?:float}
     * } $payload
     */
    public function blockFutureTrials(array $payload): void
    {
        $address = Arr::get($payload, 'address', []);

        OrganizationTrialBlock::query()->updateOrCreate(
            [
                'first_user_cpf_cnpj' => $this->normalizeCpfCnpj((string) $payload['first_user_cpf_cnpj']),
            ],
            [
                'first_user_email' => $this->normalizeEmail((string) $payload['first_user_email']),
                'organization_id' => (int) $payload['organization_id'],
                'unit_id' => (int) $payload['unit_id'],
                'reason' => (string) ($payload['reason'] ?? 'account_cancelled'),
                'blocked_at' => now(),
                'cep' => $this->normalizeCep((string) ($address['cep'] ?? '')),
                'logradouro' => $this->normalizeText((string) ($address['logradouro'] ?? '')),
                'numero' => $this->normalizeText((string) ($address['numero'] ?? '')),
                'bairro' => $this->normalizeText((string) ($address['bairro'] ?? '')),
                'cidade' => $this->normalizeText((string) ($address['cidade'] ?? '')),
                'estado' => strtoupper($this->normalizeText((string) ($address['estado'] ?? ''))),
                'latitude' => isset($address['latitude']) ? (float) $address['latitude'] : null,
                'longitude' => isset($address['longitude']) ? (float) $address['longitude'] : null,
            ]
        );
    }

    private function normalizeCpfCnpj(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    private function normalizeEmail(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    private function normalizeCep(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    private function normalizeText(string $value): string
    {
        return trim($value);
    }
}
