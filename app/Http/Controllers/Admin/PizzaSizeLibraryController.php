<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogClass;
use App\Models\PizzaSizeTemplate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PizzaSizeLibraryController extends Controller
{
    private const PIZZA_SIZE_RULES = [
        'Broto' => [
            'sort_order' => 10,
            'slice_count' => 1,
            'diameter_cm' => 12.00,
            'flavors_allowed' => 1,
        ],
        'Pequena' => [
            'sort_order' => 20,
            'slice_count' => 1,
            'diameter_cm' => 20.00,
            'flavors_allowed' => 1,
        ],
        'Media' => [
            'sort_order' => 30,
            'slice_count' => 4,
            'diameter_cm' => 25.00,
            'flavors_allowed' => 2,
        ],
        'Grande' => [
            'sort_order' => 40,
            'slice_count' => 4,
            'diameter_cm' => 30.00,
            'flavors_allowed' => 2,
        ],
        'Big' => [
            'sort_order' => 50,
            'slice_count' => 4,
            'diameter_cm' => 40.00,
            'flavors_allowed' => 3,
        ],
    ];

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
            ->get();

        $selectedClass = $classes->firstWhere('id', $selectedClassId);
        $isPizzaClass = $selectedClass !== null
            && in_array((string) $selectedClass->slug, ['pizza', 'pizzas'], true);

        if ($isPizzaClass) {
            $this->syncPizzaClassTemplates($organizationId, $unitId, $selectedClassId);

            $sizes = PizzaSizeTemplate::query()
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->where('catalog_class_id', $selectedClassId)
                ->where('active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $sizes = $sizes
                ->filter(fn(PizzaSizeTemplate $size): bool => array_key_exists(trim((string) $size->name), self::PIZZA_SIZE_RULES))
                ->sortBy(fn(PizzaSizeTemplate $size): int => self::PIZZA_SIZE_RULES[trim((string) $size->name)]['sort_order']);
        }

        $sizes = $sizes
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

        if ($isPizzaClass) {
            throw ValidationException::withMessages([
                'catalog_class_id' => 'Para pizza, os tamanhos sao fixos e so podem ser editados.',
            ]);
        }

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

    public function update(Request $request, PizzaSizeTemplate $pizzaSizeTemplate, TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        abort_unless(
            (int) $pizzaSizeTemplate->organization_id === $organizationId
                && (int) $pizzaSizeTemplate->unit_id === $unitId,
            404
        );

        $selectedClass = CatalogClass::query()
            ->where('id', $pizzaSizeTemplate->catalog_class_id)
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->first(['slug']);

        $isPizzaClass = $selectedClass !== null
            && in_array((string) $selectedClass->slug, ['pizza', 'pizzas'], true);

        if (! $isPizzaClass) {
            abort(404);
        }

        $sizeName = trim((string) $pizzaSizeTemplate->name);

        if (! array_key_exists($sizeName, self::PIZZA_SIZE_RULES)) {
            throw ValidationException::withMessages([
                'size' => 'Somente os tamanhos fixos de pizza podem ser editados nesta tela.',
            ]);
        }

        $payload = $request->validate([
            'slice_count' => ['required', 'integer', 'min:1', 'max:99'],
            'diameter_cm' => ['required', 'numeric', 'min:1', 'max:999.99'],
            'flavors_allowed' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $pizzaSizeTemplate->forceFill([
            'slice_count' => (int) $payload['slice_count'],
            'diameter_cm' => (float) $payload['diameter_cm'],
            'flavors_allowed' => (int) $payload['flavors_allowed'],
            'sort_order' => self::PIZZA_SIZE_RULES[$sizeName]['sort_order'],
            'active' => true,
        ])->save();

        return redirect()
            ->route('adm.produtos.pizza-sizes.index', ['class_id' => $pizzaSizeTemplate->catalog_class_id])
            ->with('success', 'Tamanho de pizza atualizado com sucesso.');
    }

    private function syncPizzaClassTemplates(int $organizationId, int $unitId, int $classId): void
    {
        $templates = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $classId)
            ->get();

        foreach (self::PIZZA_SIZE_RULES as $name => $rule) {
            /** @var PizzaSizeTemplate|null $template */
            $template = $templates->first(static fn(PizzaSizeTemplate $item): bool => trim((string) $item->name) === $name);

            if ($template === null) {
                PizzaSizeTemplate::query()->create([
                    'organization_id' => $organizationId,
                    'unit_id' => $unitId,
                    'catalog_class_id' => $classId,
                    'name' => $name,
                    'type' => null,
                    'slice_count' => (int) $rule['slice_count'],
                    'diameter_cm' => (float) $rule['diameter_cm'],
                    'flavors_allowed' => (int) $rule['flavors_allowed'],
                    'sort_order' => (int) $rule['sort_order'],
                    'active' => true,
                ]);

                continue;
            }

            $template->forceFill([
                'sort_order' => (int) $rule['sort_order'],
                'active' => true,
            ])->save();
        }

        PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $classId)
            ->whereNotIn('name', array_keys(self::PIZZA_SIZE_RULES))
            ->update(['active' => false]);
    }
}
