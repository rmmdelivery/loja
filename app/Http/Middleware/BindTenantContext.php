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

        // Resolver tenant pelo host: slug_unit.ebdsystem.com.br
        $host = $request->getHost();
        $subdomain = explode('.', $host)[0] ?? null;

        if ($subdomain && strpos($subdomain, '_') !== false) {
            [$orgSlug, $unitSlug] = explode('_', $subdomain, 2);
        } else {
            // Fallback: se não conseguir parsear, tentar usar o subdomain como org slug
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
                    ? (string) config('tenancy.domains.production', 'ebdsystem.com.br')
                    : (string) config('tenancy.domains.development', 'edbsystem.lvh.me');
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

        // Buscar organization por slug
        $org = Organization::active()->bySlug($orgSlug)->first();

        if (!$org) {
            abort(404, 'Organization não encontrada.');
        }

        // Buscar unit (se não especificada, usar headquarters)
        if ($unitSlug) {
            $unit = $org->units()->active()->bySlug($unitSlug)->first();
            if (!$unit) {
                abort(404, 'Unit não encontrada.');
            }
        } else {
            $unit = $org->headquarters();
        }

        // Injetar TenantContext no container
        app()->instance(TenantContext::class, new TenantContext($org->id, $unit->id, $userId));

        return $next($request);
    }
}

