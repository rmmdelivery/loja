<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\Unit;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BindTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $userId = $user?->id;

        $host = strtolower($request->getHost());
        $normalizedHost = preg_replace('/^www\./', '', $host) ?? $host;
        $baseDomains = $this->configuredBaseDomains();
        $isBaseDomainRequest = in_array($normalizedHost, $baseDomains, true)
            || ! str_contains($normalizedHost, '.')
            || in_array($normalizedHost, ['127.0.0.1', '::1'], true);

        $subdomain = null;

        if (! $isBaseDomainRequest) {
            foreach ($baseDomains as $baseDomain) {
                $suffix = '.' . $baseDomain;

                if (str_ends_with($normalizedHost, $suffix)) {
                    $subdomain = substr($normalizedHost, 0, -strlen($suffix));
                    break;
                }
            }
        }

        if ($subdomain === null && ! $isBaseDomainRequest) {
            $subdomain = explode('.', $normalizedHost)[0] ?? null;
        }

        if ($subdomain && strpos($subdomain, '_') !== false) {
            [$orgSlug, $unitSlug] = explode('_', $subdomain, 2);
        } else {
            $orgSlug = $subdomain;
            $unitSlug = null;
        }

        // Se usuário logado acessar host sem org_unit, redireciona para host canônico com slug.
        if ($user && (! $subdomain || strpos((string) $subdomain, '_') === false)) {
            $organizationSlug = (string) Organization::query()
                ->whereKey($user->organization_id)
                ->value('slug');
            $unitSlug = (string) Unit::query()
                ->where('organization_id', $user->organization_id)
                ->whereKey($user->unit_id)
                ->value('slug');

            if ($organizationSlug !== '' && $unitSlug !== '') {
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
                $canonicalHost = "{$organizationSlug}_{$unitSlug}.{$baseDomain}";
                $canonicalUrl = "{$scheme}://{$canonicalHost}{$portSuffix}{$request->getRequestUri()}";

                return redirect()->away($canonicalUrl);
            }

            app()->instance(TenantContext::class, new TenantContext(
                (int) $user->organization_id,
                (int) $user->unit_id,
                $userId
            ));

            return $next($request);
        }

        if (! $orgSlug) {
            app()->instance(TenantContext::class, $this->resolveFallbackTenant($userId));

            return $next($request);
        }

        $org = Organization::query()->active()->bySlug($orgSlug)->first();

        if (! $org) {
            abort(404, 'Organization não encontrada.');
        }

        if ($unitSlug) {
            $unit = $org->units()->active()->bySlug($unitSlug)->first();
        } else {
            $unit = $org->units()->active()->headquarters()->first()
                ?? $org->units()->active()->first();
        }

        if (! $unit) {
            abort(404, 'Unit não encontrada.');
        }

        app()->instance(TenantContext::class, new TenantContext($org->id, $unit->id, $userId));

        return $next($request);
    }

    private function configuredBaseDomains(): array
    {
        $domains = config('tenancy.domains', []);

        if (! is_array($domains)) {
            return [];
        }

        return collect($domains)
            ->flatten()
            ->map(static fn ($domain) => strtolower(trim((string) $domain)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function resolveFallbackTenant(?int $userId = null): TenantContext
    {
        $organizationSlug = trim((string) config('tenancy.fallback.organization_slug', ''));
        $unitSlug = trim((string) config('tenancy.fallback.unit_slug', ''));

        // Segurança multi-tenant: sem fallback explicitamente configurado,
        // o domínio base não pode herdar dados do primeiro tenant ativo.
        if ($organizationSlug === '') {
            return new TenantContext(0, 0, $userId);
        }

        $org = Organization::query()
            ->active()
            ->bySlug($organizationSlug)
            ->first();

        if (! $org) {
            return new TenantContext(0, 0, $userId);
        }

        if ($unitSlug !== '') {
            $unit = $org->units()->active()->bySlug($unitSlug)->first();
        } else {
            $unit = $org->units()->active()->headquarters()->first()
                ?? $org->units()->active()->first();
        }

        if (! $unit) {
            return new TenantContext($org->id, 0, $userId);
        }

        return new TenantContext($org->id, $unit->id, $userId);
    }
}

