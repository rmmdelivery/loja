<?php

namespace App\Http\Requests\Auth;

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use App\Rules\CpfCnpj;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $identifier = trim((string) $this->input('login', $this->input('email', '')));
        $identifier = Str::lower($identifier);

        $this->merge([
            'login' => $identifier,
            'email' => $identifier,
        ]);
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $tenantCredentials = $this->resolveTenantCredentials();

        if ($this->authenticateWithDeveloperEnvUser($tenantCredentials)) {
            return;
        }

        if ($tenantCredentials !== null) {
            $tenantUser = $this->resolveUserByIdentifier();
            $canCrossOrganization = $tenantUser?->hasRole(User::ROLE_DESENVOLVEDOR) ?? false;

            if (
                ! $tenantUser
                || (! $canCrossOrganization
                    && (int) $tenantUser->organization_id !== (int) $tenantCredentials['organization_id'])
            ) {
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }

            if ($this->isInactiveUser($tenantUser)) {
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    'email' => 'Sua conta esta inativada. Use "Esqueci minha senha" para reativar e redefinir a senha.',
                ]);
            }

            $canCrossUnit = in_array($tenantUser->role, [User::ROLE_GERENTE, User::ROLE_ADM, User::ROLE_DESENVOLVEDOR], true);
            $sameUnit = (int) $tenantUser->unit_id === (int) $tenantCredentials['unit_id'];

            if (! $canCrossUnit && ! $sameUnit) {
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }

            if (! $tenantUser || ! Hash::check((string) $this->string('password'), (string) $tenantUser->password)) {
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }

            Auth::login($tenantUser, $this->boolean('remember'));
            RateLimiter::clear($this->throttleKey());
            return;
        }

        $user = $this->resolveUserByIdentifier();

        if (! $user || ! Hash::check((string) $this->string('password'), (string) $user->password)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if ($this->isInactiveUser($user)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'Sua conta esta inativada. Use "Esqueci minha senha" para reativar e redefinir a senha.',
            ]);
        }

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        $identifier = (string) $this->input('login', $this->input('email', ''));

        return Str::transliterate(Str::lower($identifier) . '|' . $this->ip() . '|' . $this->getHost());
    }

    private function resolveUserByIdentifier(): ?User
    {
        $identifier = trim((string) $this->input('login', $this->input('email', '')));
        $emailIdentifier = Str::lower($identifier);
        $digits = preg_replace('/\D+/', '', $identifier) ?? '';

        if (filter_var($emailIdentifier, FILTER_VALIDATE_EMAIL)) {
            return User::query()
                ->whereRaw('LOWER(email) = ?', [$emailIdentifier])
                ->first();
        }

        if ($digits !== '' && CpfCnpj::isValidCpfOrCnpj($digits)) {
            return User::query()->where('cpf_cnpj', $digits)->first();
        }

        return null;
    }

    /**
     * Resolve organization/unit from host using the unit slug as canonical subdomain.
     * Legacy hosts in the org_slug_unit_slug.domain format remain readable.
     *
     * @return array{organization_id:int, unit_id:int}|null
     */
    private function resolveTenantCredentials(): ?array
    {
        $host = $this->extractHostFromRequest();
        $subdomain = explode('.', $host)[0] ?? '';

        if ($subdomain === '') {
            return null;
        }

        if (str_contains($subdomain, '_')) {
            [$orgSlug, $unitSlug] = explode('_', $subdomain, 2);

            $org = Organization::query()
                ->active()
                ->bySlug($orgSlug)
                ->first();

            if (! $org) {
                return null;
            }

            $unit = $org->units()
                ->active()
                ->bySlug($unitSlug)
                ->first();
        } else {
            $unit = \App\Models\Unit::query()
                ->active()
                ->bySlug($subdomain)
                ->first();

            if ($unit) {
                $org = Organization::query()
                    ->active()
                    ->whereKey($unit->organization_id)
                    ->first();
            }
        }

        if (! $unit || ! $org) {
            return null;
        }

        return [
            'organization_id' => $org->id,
            'unit_id' => $unit->id,
        ];
    }

    private function extractHostFromRequest(): string
    {
        $forwardedHost = (string) $this->headers->get('x-forwarded-host', '');
        if ($forwardedHost !== '') {
            $first = trim(explode(',', $forwardedHost)[0]);
            return strtolower((string) preg_replace('/:\\d+$/', '', $first));
        }

        $headerHost = (string) $this->header('Host', '');
        if ($headerHost !== '') {
            return strtolower((string) preg_replace('/:\\d+$/', '', $headerHost));
        }

        return strtolower((string) $this->getHost());
    }

    private function authenticateWithDeveloperEnvUser(?array $tenantCredentials): bool
    {
        $enabled = filter_var(config('auth.developer_login.enabled', false), FILTER_VALIDATE_BOOL);

        if (! $enabled || ! app()->environment(['local', 'testing'])) {
            return false;
        }

        $devEmail = trim((string) config('auth.developer_login.email', ''));
        $devPassword = (string) config('auth.developer_login.password', '');
        $devName = trim((string) config('auth.developer_login.name', 'Desenvolvedor'));
        $inputIdentifier = strtolower(trim((string) $this->input('email', '')));

        if ($devEmail === '' || $devPassword === '' || $inputIdentifier !== strtolower($devEmail)) {
            return false;
        }

        if (! hash_equals($devPassword, (string) $this->string('password'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $tenant = $tenantCredentials ?? $this->resolveTenantCredentialsFromFallback();

        if ($tenant === null) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'Nao foi possivel resolver o tenant para login de desenvolvedor.',
            ]);
        }

        $existingUser = User::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($devEmail)])
            ->first();

        if ($existingUser && ! $existingUser->hasRole(User::ROLE_DESENVOLVEDOR)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'DEV_LOGIN_EMAIL conflita com um usuario real. Altere o DEV_LOGIN_EMAIL para um endereco exclusivo de desenvolvimento.',
            ]);
        }

        $user = $existingUser ?? new User(['email' => $devEmail]);

        $user->name = $devName !== '' ? $devName : 'Desenvolvedor';
        $user->role = User::ROLE_DESENVOLVEDOR;
        $user->organization_id = (int) $tenant['organization_id'];
        $user->unit_id = (int) $tenant['unit_id'];
        $user->active = true;
        $user->deactivated_at = null;
        $user->must_change_password = false;

        if (! $user->email_verified_at) {
            $user->email_verified_at = Carbon::now();
        }

        if (! $user->exists || ! Hash::check($devPassword, (string) $user->password)) {
            $user->password = Hash::make($devPassword);
        }

        $user->save();

        Auth::login($user, $this->boolean('remember'));
        RateLimiter::clear($this->throttleKey());

        return true;
    }

    private function isInactiveUser(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return (isset($user->active) && ! (bool) $user->active)
            || $user->deactivated_at !== null;
    }

    /**
     * @return array{organization_id:int, unit_id:int}|null
     */
    private function resolveTenantCredentialsFromFallback(): ?array
    {
        $organizationSlug = trim((string) config('tenancy.fallback.organization_slug', ''));
        $unitSlug = trim((string) config('tenancy.fallback.unit_slug', ''));

        if ($organizationSlug === '') {
            return null;
        }

        $org = Organization::query()
            ->active()
            ->bySlug($organizationSlug)
            ->first();

        if (! $org) {
            return null;
        }

        $unit = $unitSlug !== ''
            ? $org->units()->active()->bySlug($unitSlug)->first()
            : ($org->units()->active()->headquarters()->first() ?? $org->units()->active()->first());

        if (! $unit instanceof Unit) {
            return null;
        }

        return [
            'organization_id' => (int) $org->id,
            'unit_id' => (int) $unit->id,
        ];
    }
}
