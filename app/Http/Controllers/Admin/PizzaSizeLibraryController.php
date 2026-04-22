<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogClass;
use App\Models\PizzaSizeTemplate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PizzaSizeLibraryController extends Controller
{
    public function index(TenantContext $tenantContext): View
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $classes = CatalogClass::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->where('slug', '!=', 'bebidas')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $selectedClassId = (int) ($classes->pluck('id')->contains((int) request('class_id'))
            ? (int) request('class_id')
            : (int) ($classes->first()?->id ?? 0));

        $sizes = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $selectedClassId)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static function (PizzaSizeTemplate $size): array {
                return [
                    'id' => (int) $size->id,
                    'name' => trim((string) $size->name),
                    'type' => (string) ($size->type ?? ''),
                    'slice_count' => $size->slice_count === null ? '' : (string) $size->slice_count,
                    'diameter_cm' => $size->diameter_cm === null ? '' : number_format((float) $size->diameter_cm, 2, '.', ''),
                    'flavors_allowed' => $size->flavors_allowed === null ? '' : (string) $size->flavors_allowed,
                ];
            })
            ->values();

        $selectedClass = $classes->firstWhere('id', $selectedClassId);
        $isPizzaClass = $selectedClass !== null
            && in_array((string) $selectedClass->slug, ['pizza', 'pizzas'], true);

        return view('adm.produtos.pizza-sizes.index', [
            'classes' => $classes,
            'selectedClassId' => $selectedClassId,
            'isPizzaClass' => $isPizzaClass,
            'sizes' => $sizes,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        // Validate the class first so we know which fields to require
        $classValidated = $request->validate([
            'catalog_class_id' => [
                'required',
                'integer',
                Rule::exists('catalog_classes', 'id')->where(static function ($query) use ($tenantContext): void {
                    $query
                        ->where('organization_id', $tenantContext->organizationId())
                        ->where('unit_id', $tenantContext->unitId())
                        ->where('active', true)
                        ->where('slug', '!=', 'bebidas');
                }),
            ],
        ]);

        $classId = (int) $classValidated['catalog_class_id'];

        $selectedClass = CatalogClass::query()
            ->where('id', $classId)
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->first(['slug']);

        $isPizzaClass = $selectedClass !== null
            && in_array((string) $selectedClass->slug, ['pizza', 'pizzas'], true);

        $rules = ['name' => ['required', 'string', 'max:80']];

        if ($isPizzaClass) {
            $rules['slice_count']     = ['required', 'integer', 'min:1', 'max:99'];
            $rules['diameter_cm']     = ['required', 'numeric', 'min:1', 'max:999.99'];
            $rules['flavors_allowed'] = ['required', 'integer', 'min:1', 'max:10'];
        } else {
            $rules['type'] = ['required', 'string', Rule::in(['peso', 'quantidade'])];
        }

        $payload = $request->validate($rules);

        $normalizedName = trim((string) $payload['name']);

        $duplicateQuery = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $classId)
            ->where('active', true)
            ->where('name', $normalizedName);

        if ($isPizzaClass) {
            $duplicateQuery
                ->where('slice_count', (int) $payload['slice_count'])
                ->where('diameter_cm', (float) $payload['diameter_cm'])
                ->where('flavors_allowed', (int) $payload['flavors_allowed']);
        } else {
            $duplicateQuery->where('type', $payload['type']);
        }

        if ($duplicateQuery->exists()) {
            return back()
                ->withErrors(['name' => 'Este tamanho ja esta cadastrado para esta unidade.'])
                ->withInput();
        }

        $nextSortOrder = ((int) PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $classId)
            ->max('sort_order')) + 10;

        $newTemplate = [
            'organization_id' => $organizationId,
            'unit_id'         => $unitId,
            'catalog_class_id' => $classId,
            'name'            => $normalizedName,
            'sort_order'      => $nextSortOrder,
            'active'          => true,
        ];

        if ($isPizzaClass) {
            $newTemplate['slice_count']     = (int) $payload['slice_count'];
            $newTemplate['diameter_cm']     = (float) $payload['diameter_cm'];
            $newTemplate['flavors_allowed'] = (int) $payload['flavors_allowed'];
        } else {
            $newTemplate['type'] = $payload['type'];
        }

        PizzaSizeTemplate::query()->create($newTemplate);

        return redirect()
            ->route('adm.produtos.pizza-sizes.index', ['class_id' => $classId])
            ->with('success', 'Tamanho global salvo com sucesso.');
    }
}
