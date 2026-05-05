<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Exibe o formulário de login.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Processa o login.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        $skipDashboardReturn = (bool) $request->session()->pull('session_expired_skip_dashboard', false);

        $user = $request->user();

        // Proteção multi-tenant: nunca reaproveitar host antigo e sempre
        // redirecionar para o tenant canônico atual do usuário quando necessário.
        if ($user && ($user->hasRole('gerente') || $user->hasRole('adm') || $user->hasRole('producao') || $user->hasRole('desenvolvedor'))) {
            $defaultRedirect = $skipDashboardReturn ? '/' : route('dashboard', absolute: false);

            return redirect($this->resolveTenantAwareRedirect($request, $defaultRedirect, $skipDashboardReturn));
        }

        return redirect($this->resolveTenantAwareRedirect($request, '/', $skipDashboardReturn));
    }

    public function tenantAutoLogin(Request $request): RedirectResponse
    {
        $userId = (int) $request->query('user');
        $target = (string) $request->query('target', '/dashboard');

        $user = User::query()->find($userId);
        if (! $user) {
            return redirect()->route('login');
        }

        $expectedUnitSlug = (string) Unit::query()
            ->where('organization_id', $user->organization_id)
            ->whereKey($user->unit_id)
            ->value('slug');

        $currentHost = strtolower((string) $request->getHost());
        $currentHostTenant = $this->extractTenantFromHost($currentHost);
        $currentUnitSlug = (string) ($currentHostTenant['unit_slug'] ?? '');

        if ($expectedUnitSlug === '' || $currentUnitSlug !== $expectedUnitSlug) {
            abort(403);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $targetPath = str_starts_with($target, '/') ? $target : '/dashboard';
        if (! $this->isSafeIntendedTarget($targetPath)) {
            $targetPath = '/dashboard';
        }

        return redirect($targetPath);
    }

    /**
     * Faz logout.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $logoutRedirect = $this->resolveLogoutRedirect($request);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($logoutRedirect !== null) {
            return redirect()->away($logoutRedirect);
        }

        return redirect('/');
    }

    private function resolveLogoutRedirect(Request $request): ?string
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        if ($user->hasRole(User::ROLE_DESENVOLVEDOR)) {
            return null;
        }

        $unitSlug = (string) Unit::query()
            ->where('organization_id', $user->organization_id)
            ->whereKey($user->unit_id)
            ->value('slug');

        if ($unitSlug === '') {
            return null;
        }

        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystems.com')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');
        $port = $isProduction
            ? config('tenancy.ports.production')
            : config('tenancy.ports.development');
        $portSuffix = ! empty($port) ? ":{$port}" : '';
        $canonicalHost = strtolower("{$unitSlug}.{$baseDomain}");

        return "{$scheme}://{$canonicalHost}{$portSuffix}/vitrine";
    }

    private function resolveSafeIntendedUrl(Request $request, string $default, bool $skipDashboardTarget = false): string
    {
        $intended = (string) $request->session()->pull('url.intended', '');

        if ($intended === '') {
            return $default;
        }

        $intendedHost = parse_url($intended, PHP_URL_HOST);

        if (! is_string($intendedHost) || trim($intendedHost) === '') {
            if (! str_starts_with($intended, '/')) {
                return $default;
            }

            return $this->isSafeIntendedTarget($intended, $skipDashboardTarget) ? $intended : $default;
        }

        $currentHost = strtolower((string) $request->getHost());
        $normalizedIntendedHost = strtolower(trim($intendedHost));

        if ($normalizedIntendedHost === $currentHost) {
            return $this->isSafeIntendedTarget($intended, $skipDashboardTarget) ? $intended : $default;
        }

        return $default;
    }

    private function isSafeIntendedTarget(string $target, bool $skipDashboardTarget = false): bool
    {
        $path = parse_url($target, PHP_URL_PATH);

        if (! is_string($path) || trim($path) === '' || ! str_starts_with($path, '/')) {
            return false;
        }

        if ($skipDashboardTarget && $this->isDashboardPath($path)) {
            return false;
        }

        $query = parse_url($target, PHP_URL_QUERY);
        $uri = is_string($query) && $query !== ''
            ? $path . '?' . $query
            : $path;

        try {
            $matchedRoute = app('router')->getRoutes()->match(Request::create($uri, 'GET'));

            return in_array('GET', $matchedRoute->methods(), true)
                || in_array('HEAD', $matchedRoute->methods(), true);
        } catch (\Throwable) {
            return false;
        }
    }

    private function resolveTenantAwareRedirect(Request $request, string $default, bool $skipDashboardTarget = false): string
    {
        $safeTarget = $this->resolveSafeIntendedUrl($request, $default, $skipDashboardTarget);
        $user = $request->user();

        if (! $user) {
            return $safeTarget;
        }

        if ($user->hasRole(User::ROLE_DESENVOLVEDOR)) {
            return $safeTarget;
        }

        $unitSlug = (string) Unit::query()
            ->where('organization_id', $user->organization_id)
            ->whereKey($user->unit_id)
            ->value('slug');

        if ($unitSlug === '') {
            return $safeTarget;
        }

        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystems.com')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');
        $port = $isProduction
            ? config('tenancy.ports.production')
            : config('tenancy.ports.development');
        $portSuffix = ! empty($port) ? ":{$port}" : '';
        $canonicalHost = strtolower("{$unitSlug}.{$baseDomain}");
        $currentHost = strtolower((string) $request->getHost());

        if ($this->isBaseDomainRequest($currentHost)) {
            return $safeTarget;
        }

        // Se o login ocorreu em host de outra unidade da mesma organização,
        // preserva o host atual para evitar troca forçada para matriz.
        $currentHostTenant = $this->extractTenantFromHost($currentHost);

        if (($currentHostTenant['unit_slug'] ?? null) === $unitSlug) {
            return $safeTarget;
        }

        if ($currentHost === $canonicalHost) {
            return $safeTarget;
        }

        $path = parse_url($safeTarget, PHP_URL_PATH);
        $query = parse_url($safeTarget, PHP_URL_QUERY);

        if (! is_string($path) || trim($path) === '') {
            $path = str_starts_with($safeTarget, '/') ? $safeTarget : $default;
        }

        if (is_string($query) && $query !== '') {
            $path .= '?' . $query;
        }

        return "{$scheme}://{$canonicalHost}{$portSuffix}{$path}";
    }

    private function isDashboardPath(string $path): bool
    {
        $normalizedPath = '/' . ltrim($path, '/');

        return $normalizedPath === '/dashboard'
            || str_starts_with($normalizedPath, '/dashboard/')
            || $normalizedPath === '/adm'
            || $normalizedPath === '/gerente';
    }

    private function isBaseDomainRequest(string $host): bool
    {
        $normalizedHost = strtolower(trim(preg_replace('/^www\./', '', $host) ?? $host));

        if ($normalizedHost === '' || ! str_contains($normalizedHost, '.')) {
            return true;
        }

        return in_array($normalizedHost, $this->configuredBaseDomains(), true)
            || in_array($normalizedHost, ['127.0.0.1', '::1'], true);
    }

    /**
     * @return list<string>
     */
    private function configuredBaseDomains(): array
    {
        return collect(config('tenancy.domains', []))
            ->flatten()
            ->map(static fn($domain) => strtolower(trim((string) $domain)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array{organization_slug:?string,unit_slug:?string}
     */
    private function extractTenantFromHost(string $host): array
    {
        $normalizedHost = strtolower(trim($host));

        $baseDomains = collect(config('tenancy.domains', []))
            ->flatten()
            ->map(static fn($domain) => strtolower(trim((string) $domain)))
            ->filter()
            ->values()
            ->all();

        $subdomain = null;

        foreach ($baseDomains as $baseDomain) {
            $suffix = '.' . $baseDomain;

            if (str_ends_with($normalizedHost, $suffix)) {
                $subdomain = substr($normalizedHost, 0, -strlen($suffix));
                break;
            }
        }

        if (! is_string($subdomain) || trim($subdomain) === '') {
            return [
                'organization_slug' => null,
                'unit_slug' => null,
            ];
        }

        if (str_contains($subdomain, '_')) {
            [$organizationSlug, $unitSlug] = explode('_', $subdomain, 2);
        } else {
            $organizationSlug = null;
            $unitSlug = $subdomain;
        }

        return [
            'organization_slug' => is_string($organizationSlug) && $organizationSlug !== '' ? $organizationSlug : null,
            'unit_slug' => $unitSlug !== '' ? $unitSlug : null,
        ];
    }
}
