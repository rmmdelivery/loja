<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogClass;
use App\Models\CatalogSubclass;
use App\Services\CatalogSetupService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogStructureController extends Controller
{
    public function __construct(private readonly CatalogSetupService $catalogSetupService) {}

    public function index(TenantContext $tenantContext): View
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $this->catalogSetupService->ensureDefaults($organizationId, $unitId);

        $classes = CatalogClass::query()
            ->tenant($organizationId, $unitId)
            ->where('slug', '!=', 'bebidas')
            ->with(['subclasses' => fn($query) => $query->orderBy('sort_order')->orderBy('name')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('adm.catalogo.estrutura', [
            'classes' => $classes,
            'canManageCatalog' => request()->user()?->hasRole(['adm', 'gerente', 'desenvolvedor']) ?? false,
            'canReorderClasses' => request()->user()?->hasRole(['gerente', 'desenvolvedor']) ?? false,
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
            'use_class' => ['nullable', 'boolean'],
        ]);

        CatalogClass::query()->create([
            'organization_id' => $organizationId,
            'unit_id' => $unitId,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'sort_order' => ((int) CatalogClass::query()
                ->tenant($organizationId, $unitId)
                ->max('sort_order')) + 10,
            'is_system' => false,
            'active' => (bool) ($data['use_class'] ?? true),
        ]);

        return back()->with('success', 'Classe criada com sucesso.');
    }

    public function updateClassUsage(int $id, Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $data = $request->validate([
            'use_class' => ['required', 'boolean'],
        ]);

        $class = CatalogClass::query()
            ->tenant($organizationId, $unitId)
            ->where('id', $id)
            ->where('slug', '!=', 'bebidas')
            ->firstOrFail();

        $class->update([
            'active' => (bool) $data['use_class'],
        ]);

        return back()->with('success', 'Uso da classe atualizado com sucesso.');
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
            'sort_order' => ((int) CatalogSubclass::query()
                ->where('catalog_class_id', $data['catalog_class_id'])
                ->max('sort_order')) + 10,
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

    public function reorderClasses(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $data = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => [
                'required',
                'integer',
                Rule::exists('catalog_classes', 'id')->where(function ($query) use ($organizationId, $unitId) {
                    return $query
                        ->where('organization_id', $organizationId)
                        ->where('unit_id', $unitId)
                        ->where('slug', '!=', 'bebidas');
                }),
            ],
        ]);

        $availableIds = CatalogClass::query()
            ->tenant($organizationId, $unitId)
            ->where('slug', '!=', 'bebidas')
            ->pluck('id')
            ->all();

        $orderedIds = array_values(array_unique(array_map('intval', $data['ordered_ids'])));
        $normalizedAvailableIds = $availableIds;
        $normalizedOrderedIds = $orderedIds;

        sort($normalizedAvailableIds);
        sort($normalizedOrderedIds);

        if ($normalizedAvailableIds !== $normalizedOrderedIds) {
            return response()->json([
                'message' => 'A lista enviada nao corresponde as classes disponiveis para ordenacao.',
            ], 422);
        }

        DB::transaction(function () use ($orderedIds, $organizationId, $unitId): void {
            foreach ($orderedIds as $index => $classId) {
                CatalogClass::query()
                    ->tenant($organizationId, $unitId)
                    ->whereKey($classId)
                    ->update(['sort_order' => ($index + 1) * 10]);
            }
        });

        return response()->json([
            'message' => 'Ordem atualizada com sucesso.',
        ]);
    }

    public function reorderSubclasses(Request $request, CatalogClass $class, TenantContext $tenantContext): JsonResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        abort_unless(
            $class->organization_id === $organizationId
                && $class->unit_id === $unitId
                && $class->slug !== 'bebidas',
            404,
        );

        $data = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => [
                'required',
                'integer',
                Rule::exists('catalog_subclasses', 'id')->where(function ($query) use ($class) {
                    return $query->where('catalog_class_id', $class->id);
                }),
            ],
        ]);

        $availableIds = CatalogSubclass::query()
            ->where('catalog_class_id', $class->id)
            ->pluck('id')
            ->all();

        $orderedIds = array_values(array_unique(array_map('intval', $data['ordered_ids'])));
        $normalizedAvailableIds = $availableIds;
        $normalizedOrderedIds = $orderedIds;

        sort($normalizedAvailableIds);
        sort($normalizedOrderedIds);

        if ($normalizedAvailableIds !== $normalizedOrderedIds) {
            return response()->json([
                'message' => 'A lista enviada nao corresponde as subclasses disponiveis para ordenacao.',
            ], 422);
        }

        DB::transaction(function () use ($orderedIds, $class): void {
            foreach ($orderedIds as $index => $subclassId) {
                CatalogSubclass::query()
                    ->where('catalog_class_id', $class->id)
                    ->whereKey($subclassId)
                    ->update(['sort_order' => ($index + 1) * 10]);
            }
        });

        return response()->json([
            'message' => 'Ordem das subclasses atualizada com sucesso.',
        ]);
    }
}
