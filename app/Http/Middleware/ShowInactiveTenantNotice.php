<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\Unit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class ShowInactiveTenantNotice
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolveTenantFromHost((string) $request->getHost());

        if ($tenant === null) {
            return $next($request);
        }

        $organization = $tenant['organization'];
        $unit = $tenant['unit'];

        $isInactive = ! (bool) $organization->active || ! (bool) $unit->active;

        if (! $isInactive) {
            return $next($request);
        }

        $deactivatedAt = $unit->deactivated_at
            ?? $organization->deactivated_at
            ?? now();

        $deactivatedAt = $deactivatedAt instanceof Carbon
            ? $deactivatedAt
            : Carbon::parse((string) $deactivatedAt);

        $domainReleaseAt = $deactivatedAt->copy()->addDays(30);
        $purgeAt = $deactivatedAt->copy()->addDays(90);

        return response()->view('tenant.inactive', [
            'organization' => $organization,
            'unit' => $unit,
            'deactivatedAt' => $deactivatedAt,
            'domainReleaseAt' => $domainReleaseAt,
            'purgeAt' => $purgeAt,
            'daysUntilDomainRelease' => $this->remainingDaysUntil($domainReleaseAt),
            'daysUntilPurge' => $this->remainingDaysUntil($purgeAt),
            'domainAlreadyReleased' => now()->greaterThanOrEqualTo($domainReleaseAt),
            'baseRecoveryUrl' => $this->resolveBaseRecoveryUrl(),
        ]);
    }

    private function remainingDaysUntil(Carbon $target): int
    {
        $seconds = now()->diffInSeconds($target, false);

        if ($seconds <= 0) {
            return 0;
        }

        return (int) ceil($seconds / 86400);
    }

    /**
     * @return array{organization:Organization,unit:Unit}|null
     */
    private function resolveTenantFromHost(string $host): ?array
    {
        $normalizedHost = strtolower(trim(preg_replace('/^www\./', '', $host) ?? $host));
        $baseDomains = $this->configuredBaseDomains();

        if ($normalizedHost === '' || in_array($normalizedHost, $baseDomains, true)) {
            return null;
        }

        $subdomain = null;

        foreach ($baseDomains as $baseDomain) {
            $suffix = '.' . $baseDomain;

            if (str_ends_with($normalizedHost, $suffix)) {
                $subdomain = substr($normalizedHost, 0, -strlen($suffix));
                break;
            }
        }

        if (! is_string($subdomain) || trim($subdomain) === '') {
            return null;
        }

        if (str_contains($subdomain, '_')) {
            [$organizationSlug, $unitSlug] = explode('_', $subdomain, 2);

            $organization = Organization::query()->where('slug', $organizationSlug)->first();

            if (! $organization) {
                return null;
            }

            $unit = Unit::query()
                ->where('organization_id', (int) $organization->id)
                ->where('slug', (string) $unitSlug)
                ->first();
        } else {
            $unit = Unit::query()->where('slug', $subdomain)->first();

            if (! $unit) {
                return null;
            }

            $organization = Organization::query()->whereKey((int) $unit->organization_id)->first();
        }

        if (! $unit || ! $organization) {
            return null;
        }

        return [
            'organization' => $organization,
            'unit' => $unit,
        ];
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

    private function resolveBaseRecoveryUrl(): string
    {
        $isProduction = app()->environment('production');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystems.com')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $port = $isProduction
            ? config('tenancy.ports.production')
            : config('tenancy.ports.development');
        $portSuffix = ! empty($port) ? ":{$port}" : '';

        return "{$scheme}://{$baseDomain}{$portSuffix}/forgot-password";
    }
}
