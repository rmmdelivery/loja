<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogClass;
use App\Models\CatalogSubclass;
use App\Services\CatalogSetupService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogStructureController extends Controller
{
    public function __construct(private readonly CatalogSetupService $catalogSetupService)
    {
    }

    public function index(TenantContext $tenantContext): View
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $this->catalogSetupService->ensureDefaults($organizationId, $unitId);

        $classes = CatalogClass::query()
            ->tenant($organizationId, $unitId)
            ->where('slug', '!=', 'bebidas')
            ->with(['subclasses' => fn ($query) => $query->orderBy('name')])
            ->orderBy('is_system', 'desc')
            ->orderBy('name')
            ->get();

        return view('adm.catalogo.estrutura', [
            'classes' => $classes,
        ]);
    }

    public function storeClass(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('catalog_classes', 'slug')->where(function ($query) use ($organizationId, $unitId, $request) {
                    return $query
                        ->where('organization_id', $organizationId)
                        ->where('unit_id', $unitId)
                        ->where('slug', Str::slug((string) $request->input('name')));
                }),
            ],
        ]);

        CatalogClass::query()->create([
            'organization_id' => $organizationId,
            'unit_id' => $unitId,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'is_system' => false,
            'active' => true,
        ]);

        return back()->with('success', 'Classe criada com sucesso.');
    }

    public function storeSubclass(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $data = $request->validate([
            'catalog_class_id' => [
                'required',
                'integer',
                Rule::exists('catalog_classes', 'id')->where(function ($query) use ($organizationId, $unitId) {
                    return $query
                        ->where('organization_id', $organizationId)
                        ->where('unit_id', $unitId)
                        ->where('slug', '!=', 'bebidas');
                }),
            ],
            'name' => ['required', 'string', 'max:120'],
        ]);

        $slug = Str::slug($data['name']);

        $exists = CatalogSubclass::query()
            ->where('catalog_class_id', $data['catalog_class_id'])
            ->where('slug', $slug)
            ->exists();

        if ($exists) {
            return back()->with('error', 'Esta subclasse já existe para a classe selecionada.');
        }

        CatalogSubclass::query()->create([
            'organization_id' => $organizationId,
            'unit_id' => $unitId,
            'catalog_class_id' => $data['catalog_class_id'],
            'name' => $data['name'],
            'slug' => $slug,
            'is_system' => false,
            'active' => true,
        ]);

        return back()->with('success', 'Subclasse criada com sucesso.');
    }

    public function destroyClass(int $id, TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $class = CatalogClass::query()
            ->tenant($organizationId, $unitId)
            ->where('id', $id)
            ->where('is_system', false)
            ->where('slug', '!=', 'bebidas')
            ->firstOrFail();

        $class->subclasses()->delete();
        $class->delete();

        return back()->with('success', 'Classe removida com sucesso.');
    }

    public function destroySubclass(int $id, TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $subclass = CatalogSubclass::query()
            ->where('id', $id)
            ->where('is_system', false)
            ->whereHas('catalogClass', function ($q) use ($organizationId, $unitId) {
                $q->where('organization_id', $organizationId)
                  ->where('unit_id', $unitId)
                  ->where('slug', '!=', 'bebidas');
            })
            ->firstOrFail();

        $subclass->delete();

        return back()->with('success', 'Subclasse removida com sucesso.');
    }
}
