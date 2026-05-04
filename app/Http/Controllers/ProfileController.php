<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\StoreAddress;
use App\Models\Unit;
use App\Models\User;
use App\Http\Requests\ProfileUpdateRequest;
use App\Services\TrialEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly TrialEligibilityService $trialEligibilityService) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Deactivate the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
            'confirm_mercado_pago_disconnected' => ['required', 'accepted'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->ensureMercadoPagoDisconnected($user);

        DB::transaction(function () use ($user): void {
            $deactivatedAt = now();

            $user->forceFill([
                'active' => false,
                'deactivated_at' => $deactivatedAt,
            ])->save();

            if ($this->shouldDeactivateTenant($user)) {
                Organization::query()
                    ->whereKey((int) $user->organization_id)
                    ->update([
                        'active' => false,
                        'deactivated_at' => $deactivatedAt,
                    ]);

                Unit::query()
                    ->where('organization_id', (int) $user->organization_id)
                    ->update([
                        'active' => false,
                        'deactivated_at' => $deactivatedAt,
                    ]);

                $headquarters = Unit::query()
                    ->where('organization_id', (int) $user->organization_id)
                    ->where('is_headquarters', true)
                    ->first();

                $storeAddress = null;
                if ($headquarters) {
                    $storeAddress = StoreAddress::query()
                        ->where('organization_id', (int) $user->organization_id)
                        ->where('unit_id', (int) $headquarters->id)
                        ->first();
                }

                $this->trialEligibilityService->blockFutureTrials([
                    'first_user_cpf_cnpj' => (string) $user->cpf_cnpj,
                    'first_user_email' => (string) $user->email,
                    'organization_id' => (int) $user->organization_id,
                    'unit_id' => (int) ($headquarters?->id ?? (int) $user->unit_id),
                    'reason' => 'account_cancelled',
                    'address' => [
                        'cep' => (string) ($storeAddress?->cep ?? ''),
                        'logradouro' => (string) ($storeAddress?->logradouro ?? ''),
                        'numero' => (string) ($storeAddress?->numero ?? ''),
                        'bairro' => (string) ($storeAddress?->bairro ?? ''),
                        'cidade' => (string) ($storeAddress?->cidade ?? ''),
                        'estado' => (string) ($storeAddress?->estado ?? ''),
                        'latitude' => $storeAddress?->latitude,
                        'longitude' => $storeAddress?->longitude,
                    ],
                ]);
            }
        });

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::away($this->resolvePostDeactivationRedirectUrl())
            ->with('status', 'account-deactivated');
    }

    private function resolvePostDeactivationRedirectUrl(): string
    {
        $isProduction = app()->environment('production');

        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');

        $domain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystems.com')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');

        $port = $isProduction
            ? config('tenancy.ports.production')
            : config('tenancy.ports.development');

        $portSuffix = ! empty($port) ? ":{$port}" : '';

        return rtrim("{$scheme}://{$domain}{$portSuffix}", '/') . '/';
    }

    private function shouldDeactivateTenant(User $user): bool
    {
        if (! $user->organization_id) {
            return false;
        }

        return $user->hasRole([
            User::ROLE_GERENTE,
            User::ROLE_ADM,
            User::ROLE_DESENVOLVEDOR,
        ]);
    }

    private function ensureMercadoPagoDisconnected(User $user): void
    {
        if (! $this->shouldDeactivateTenant($user)) {
            return;
        }

        $organizationId = (int) $user->organization_id;

        $organizationConnected = \App\Models\MercadoPagoAccount::query()
            ->where('organization_id', $organizationId)
            ->whereNull('unit_id')
            ->whereNotNull('access_token')
            ->exists();

        $anyUnitConnected = \App\Models\MercadoPagoAccount::query()
            ->whereHas('unit', fn($q) => $q->where('organization_id', $organizationId))
            ->whereNotNull('access_token')
            ->exists();

        if (! $organizationConnected && ! $anyUnitConnected) {
            return;
        }

        throw ValidationException::withMessages([
            'mercado_pago' => 'Desconecte manualmente todas as contas do Mercado Pago em Admin > Mercado Pago antes de inativar a conta.',
        ])->errorBag('userDeletion');
    }
}
