<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPasswordResetLinkRequest;
use App\Models\Organization;
use App\Models\PromotionCombo;
use App\Models\Unit;
use App\Models\User;
use App\Rules\CpfCnpj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(SendPasswordResetLinkRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $identifier = trim((string) ($data['identifier'] ?? ''));

        if ($identifier === '') {
            return back()->withErrors(['identifier' => 'Informe email ou CPF para recuperar a conta.']);
        }

        $user = $this->resolveUserByIdentifier($identifier);

        if (! $user) {
            return back()
                ->withInput(['identifier' => $identifier])
                ->withErrors(['identifier' => __((string) Password::INVALID_USER)]);
        }

        $wasInactive = isset($user->active) && ! (bool) $user->active;

        try {
            $status = Password::sendResetLink(
                ['email' => (string) $user->email]
            );
        } catch (\Throwable $exception) {
            Log::warning('Failed to send password reset email', [
                'user_id' => $user->id,
                'identifier' => $identifier,
                'exception' => $exception->getMessage(),
            ]);

            return back()
                ->withInput(['identifier' => $identifier])
                ->withErrors(['identifier' => 'Nao foi possivel enviar o e-mail de recuperacao agora. Verifique a configuracao de e-mail e tente novamente.']);
        }

        if ($status !== Password::RESET_LINK_SENT) {
            return back()
                ->withInput(['identifier' => $identifier])
                ->withErrors(['identifier' => __($status)]);
        }

        if ($wasInactive) {
            $this->reactivateAccountForRecovery($user);
            $user->refresh();
        }

        $message = $wasInactive
            ? 'Conta recuperada com sucesso. Enviamos um e-mail para recadastrar sua senha.'
            : __($status);

        return back()->with('status', $message);
    }

    private function resolveUserByIdentifier(string $identifier): ?User
    {
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::query()->where('email', strtolower($identifier))->first();
        }

        $digits = preg_replace('/\D+/', '', $identifier) ?? '';

        if ($digits !== '' && CpfCnpj::isValidCpfOrCnpj($digits)) {
            return User::query()->where('cpf_cnpj', $digits)->first();
        }

        return null;
    }

    private function reactivateAccountForRecovery(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'active' => true,
                'deactivated_at' => null,
            ])->save();

            if (! $user->organization_id) {
                return;
            }

            if (! $user->hasRole([User::ROLE_GERENTE, User::ROLE_ADM, User::ROLE_DESENVOLVEDOR])) {
                return;
            }

            $organization = Organization::query()->find((int) $user->organization_id);
            $shouldResetPlan = $organization ? ! $organization->shouldKeepPlanOnReactivation() : false;

            Organization::query()
                ->whereKey((int) $user->organization_id)
                ->update([
                    'active' => true,
                    'deactivated_at' => null,
                ]);

            if ($organization && $shouldResetPlan) {
                $organization->refresh();
                $organization->resetToPostTrialBasePlan();

                $units = Unit::query()
                    ->where('organization_id', (int) $organization->id)
                    ->pluck('id');

                foreach ($units as $unitId) {
                    $activeComboIds = PromotionCombo::query()
                        ->where('organization_id', (int) $organization->id)
                        ->where('unit_id', (int) $unitId)
                        ->where('active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->pluck('id');

                    $idsToDeactivate = $activeComboIds
                        ->slice(Organization::POST_TRIAL_BASE_ACTIVE_COMBOS)
                        ->values();

                    if ($idsToDeactivate->isNotEmpty()) {
                        PromotionCombo::query()
                            ->whereIn('id', $idsToDeactivate->all())
                            ->update(['active' => false]);
                    }
                }
            }

            Unit::query()
                ->where('organization_id', (int) $user->organization_id)
                ->update([
                    'active' => true,
                    'deactivated_at' => null,
                ]);
        });
    }
}
