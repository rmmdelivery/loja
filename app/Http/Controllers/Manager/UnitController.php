<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\StoreUnitRequest;
use App\Http\Requests\Manager\UpdateUnitRequest;
use App\Models\Organization;
use App\Models\Unit;
use App\Services\ManagerUnitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class UnitController extends Controller
{
    public function __construct(private readonly ManagerUnitService $managerUnitService) {}

    public function onboardingSlug(Request $request)
    {
        $user = $request->user();
        $hqUnit = Unit::query()
            ->where('organization_id', $user->organization_id)
            ->where('is_headquarters', true)
            ->first();

        if (! $hqUnit) {
            return redirect()->route('dashboard');
        }

        return view('gerente.onboarding-slug', ['hqUnit' => $hqUnit]);
    }

    public function storeOnboardingSlug(Request $request)
    {
        $request->validate([
            'unit_slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/'],
        ], [
            'unit_slug.regex' => 'Use apenas letras minúsculas, números e hífens.',
        ]);

        $user = $request->user();
        $hqUnit = Unit::query()
            ->where('organization_id', $user->organization_id)
            ->where('is_headquarters', true)
            ->firstOrFail();

        $oldSlug = $hqUnit->slug;
        $newSlug = (string) \Illuminate\Support\Str::slug((string) $request->input('unit_slug'), '');

        if ($newSlug === $oldSlug) {
            return redirect()->route('dashboard');
        }

        $this->managerUnitService->updateBranch($user, $hqUnit, [
            'unit_slug' => $newSlug,
            'unit_name' => null,
        ]);

        // Slug mudou → novo subdomínio → auto-login para preservar sessão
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

        $signedPath = URL::temporarySignedRoute(
            'auth.tenant.auto-login',
            now()->addMinutes(5),
            ['user' => $user->id, 'target' => '/dashboard'],
            absolute: false
        );

        return redirect()->away("{$scheme}://{$newSlug}.{$baseDomain}{$portSuffix}{$signedPath}");
    }

    public function index(Request $request)
    {
        $units = $this->managerUnitService->listBranches($request->user());

        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystem.com.br')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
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
            'units'           => $units,
            'hqSlug'          => $units->firstWhere('is_headquarters', true)?->slug ?? '',
            'hqCustomized'    => (bool) ($units->firstWhere('is_headquarters', true)?->slug_customized ?? false),
            'tenantScheme'    => $scheme,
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

        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystem.com.br')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');
        $port = $isProduction
            ? config('tenancy.ports.production')
            : config('tenancy.ports.development');
        $portSuffix = ! empty($port) ? ":{$port}" : '';
        $branchAccessUrl = "{$scheme}://{$unit->slug}.{$baseDomain}{$portSuffix}/gerente/filiais";

        if ($request->wantsJson()) {
            return response()->json([
                'unit' => $unit,
                'access_url' => $branchAccessUrl,
            ], 201);
        }

        return back()->with('status', "Filial cadastrada com sucesso. Acesse em: {$branchAccessUrl}");
    }

    public function update(UpdateUnitRequest $request, Unit $unit)
    {
        $oldSlug = $unit->slug;
        $updatedUnit = $this->managerUnitService->updateBranch($request->user(), $unit, $request->validated());

        // Se o slug da Matriz mudou, redirecionar para o novo dominio tenant
        if ($unit->is_headquarters && $updatedUnit->slug !== $oldSlug) {
            $isProduction = app()->environment('production');
            $baseDomain = $isProduction
                ? (string) config('tenancy.domains.production', 'ebdsystem.com.br')
                : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
            $scheme = $isProduction
                ? (string) config('tenancy.schemes.production', 'https')
                : (string) config('tenancy.schemes.development', 'http');
            $port = $isProduction
                ? config('tenancy.ports.production')
                : config('tenancy.ports.development');
            $portSuffix = ! empty($port) ? ":{$port}" : '';

            $signedPath = URL::temporarySignedRoute(
                'auth.tenant.auto-login',
                now()->addMinutes(5),
                [
                    'user' => $request->user()->id,
                    'target' => '/gerente/filiais',
                ],
                absolute: false
            );

            $newUrl = "{$scheme}://{$updatedUnit->slug}.{$baseDomain}{$portSuffix}{$signedPath}";

            return redirect()->away($newUrl)
                ->with('status', 'Slug da Matriz atualizado com sucesso.');
        }

        return back()->with('status', 'Atualizado com sucesso.');
    }

    public function destroy(Request $request, Unit $unit)
    {
        $this->managerUnitService->deleteBranch($request->user(), $unit);

        return back()->with('status', 'Filial excluida com sucesso.');
    }
}
