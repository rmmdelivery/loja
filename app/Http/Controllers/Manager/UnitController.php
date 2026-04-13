<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\StoreUnitRequest;
use App\Models\Organization;
use App\Services\ManagerUnitService;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function __construct(private readonly ManagerUnitService $managerUnitService)
    {
    }

    public function index(Request $request)
    {
        $units = $this->managerUnitService->listBranches($request->user());
        $organizationSlug = (string) Organization::query()
            ->whereKey($request->user()->organization_id)
            ->value('slug');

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

        if ($request->wantsJson()) {
            return response()->json($units);
        }

        return view('gerente.filiais.index', [
            'units' => $units,
            'organizationSlug' => $organizationSlug,
            'tenantScheme' => $scheme,
            'tenantBaseDomain' => $baseDomain,
            'tenantPortSuffix' => $portSuffix,
        ]);
    }

    public function store(StoreUnitRequest $request)
    {
        $unit = $this->managerUnitService->createBranch(
            $request->user(),
            $request->validated()
        );

        $organizationSlug = (string) Organization::query()
            ->whereKey($request->user()->organization_id)
            ->value('slug');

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
        $branchAccessUrl = "{$scheme}://{$organizationSlug}_{$unit->slug}.{$baseDomain}{$portSuffix}/gerente/filiais";

        if ($request->wantsJson()) {
            return response()->json([
                'unit' => $unit,
                'access_url' => $branchAccessUrl,
            ], 201);
        }

        return back()->with('status', "Filial cadastrada com sucesso. Acesse em: {$branchAccessUrl}");
    }
}
