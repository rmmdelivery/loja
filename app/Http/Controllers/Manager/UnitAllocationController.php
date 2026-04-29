<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\SwitchUnitRequest;
use App\Models\Organization;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;

class UnitAllocationController extends Controller
{
    public function store(SwitchUnitRequest $request): RedirectResponse
    {
        $user = $request->user();

        $unit = Unit::query()
            ->where('organization_id', $user->organization_id)
            ->where('active', true)
            ->findOrFail((int) $request->validated('unit_id'));

        $organizationSlug = (string) Organization::query()
            ->whereKey($user->organization_id)
            ->value('slug');

        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystem.com.br')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');

        // Em ambiente local, atualiza lotacao e redireciona para host tenant com slug.
        if (! $isProduction) {
            $user->forceFill(['unit_id' => $unit->id])->save();

            $port = config('tenancy.ports.development');
            $portSuffix = ! empty($port) ? ":{$port}" : '';
            $targetUrl = "{$scheme}://{$organizationSlug}_{$unit->slug}.{$baseDomain}{$portSuffix}/dashboard";

            return redirect()->away($targetUrl);
        }

        $port = config('tenancy.ports.production');
        $portSuffix = ! empty($port) ? ":{$port}" : '';
        $targetUrl = "{$scheme}://{$organizationSlug}_{$unit->slug}.{$baseDomain}{$portSuffix}/dashboard";

        return redirect()->away($targetUrl);
    }
}
