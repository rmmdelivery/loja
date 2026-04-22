<?php

namespace App\Http\Requests\Auth;

use App\Models\Organization;
use App\Models\User;
use App\Rules\CpfCnpj;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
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
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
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

        if ($tenantCredentials !== null) {
            $tenantUser = $this->resolveUserByIdentifier();

            if (
                ! $tenantUser
                || (int) $tenantUser->organization_id !== (int) $tenantCredentials['organization_id']
            ) {
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }

            $canCrossUnit = in_array($tenantUser->role, [User::ROLE_GERENTE, User::ROLE_ADM], true);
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
        $identifier = (string) $this->input('email', '');

        return Str::transliterate(Str::lower($identifier) . '|' . $this->ip() . '|' . $this->getHost());
    }

    private function resolveUserByIdentifier(): ?User
    {
        $identifier = trim((string) $this->input('email', ''));
        $digits = preg_replace('/\D+/', '', $identifier) ?? '';

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::query()->where('email', $identifier)->first();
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
}
