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
    /**
     * Chave: sort_order (identificador estável). Nome é livre para edição.
     */
    private const PIZZA_SIZE_RULES = [
        10 => ['default_name' => 'Broto',   'slice_count' => 4,  'flavors_allowed' => 1],
        20 => ['default_name' => 'Pequena', 'slice_count' => 6,  'flavors_allowed' => 2],
        30 => ['default_name' => 'Media',   'slice_count' => 8,  'flavors_allowed' => 2],
        40 => ['default_name' => 'Grande',  'slice_count' => 8,  'flavors_allowed' => 2],
        50 => ['default_name' => 'Big',     'slice_count' => 12, 'flavors_allowed' => 4],
    ];

    private const NON_PIZZA_SIZE_RULES = [
        10 => ['default_name' => 'Normal', 'default_active' => true],
        20 => ['default_name' => 'Pequena', 'default_active' => false],
        30 => ['default_name' => 'Media', 'default_active' => false],
        40 => ['default_name' => 'Grande', 'default_active' => false],
        50 => ['default_name' => 'Big', 'default_active' => false],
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
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $sizes = $sizes
                ->filter(fn(PizzaSizeTemplate $size): bool => array_key_exists((int) $size->sort_order, self::PIZZA_SIZE_RULES))
                ->sortBy([
                    fn(PizzaSizeTemplate $a, PizzaSizeTemplate $b): int => (int) $b->active <=> (int) $a->active,
                    fn(PizzaSizeTemplate $a, PizzaSizeTemplate $b): int => (int) $a->sort_order <=> (int) $b->sort_order,
                ]);
        } elseif ($selectedClassId > 0) {
            $this->syncNonPizzaClassTemplates($organizationId, $unitId, $selectedClassId);

            $sizes = PizzaSizeTemplate::query()
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->where('catalog_class_id', $selectedClassId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->filter(fn(PizzaSizeTemplate $size): bool => array_key_exists((int) $size->sort_order, self::NON_PIZZA_SIZE_RULES))
                ->sortBy([
                    fn(PizzaSizeTemplate $a, PizzaSizeTemplate $b): int => (int) $b->active <=> (int) $a->active,
                    fn(PizzaSizeTemplate $a, PizzaSizeTemplate $b): int => (int) $a->sort_order <=> (int) $b->sort_order,
                ]);
        }

        $sizes = $sizes
            ->map(static function (PizzaSizeTemplate $size): array {
                return [
                    'id'             => (int) $size->id,
                    'name'           => trim((string) $size->name),
                    'sort_order'     => (int) $size->sort_order,
                    'slice_count'    => $size->slice_count === null ? '' : (string) $size->slice_count,
                    'flavors_allowed' => $size->flavors_allowed === null ? '' : (string) $size->flavors_allowed,
                    'active'         => (bool) $size->active,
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

        throw ValidationException::withMessages([
            'catalog_class_id' => 'Para esta classe, os tamanhos sao fixos e devem ser editados em lote.',
        ]);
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

        $sortOrder = (int) $pizzaSizeTemplate->sort_order;

        if (! array_key_exists($sortOrder, self::PIZZA_SIZE_RULES)) {
            throw ValidationException::withMessages([
                'size' => 'Somente os tamanhos fixos de pizza podem ser editados nesta tela.',
            ]);
        }

        $payload = $request->validate([
            'use_class' => ['required', 'boolean'],
            'slice_count' => ['required_if:use_class,1', 'nullable', 'integer', 'min:1', 'max:99'],
            'flavors_allowed' => ['required_if:use_class,1', 'nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $useClass = (bool) $payload['use_class'];

        $updates = [
            'active' => $useClass,
        ];

        if ($useClass) {
            $updates['slice_count'] = (int) $payload['slice_count'];
            $updates['flavors_allowed'] = (int) $payload['flavors_allowed'];
        }

        $pizzaSizeTemplate->forceFill($updates)->save();

        return redirect()
            ->route('adm.produtos.pizza-sizes.index', ['class_id' => $pizzaSizeTemplate->catalog_class_id])
            ->with('success', 'Uso do tamanho de pizza atualizado com sucesso.');
    }

    public function batchUpdate(Request $request, TenantContext $tenantContext): \Illuminate\Http\JsonResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $classId = (int) $request->input('catalog_class_id');
        $selectedClass = CatalogClass::query()
            ->where('id', $classId)
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->first(['id', 'slug']);

        $isPizzaClass = $selectedClass !== null
            && (int) $selectedClass->id === 1
            && in_array((string) $selectedClass->slug, ['pizza', 'pizzas'], true);

        $rules = [
            'catalog_class_id' => ['required', 'integer'],
            'sizes'            => ['required', 'array'],
            'sizes.*.id'              => ['required', 'integer'],
            'sizes.*.use_class'       => ['required', 'boolean'],
            'sizes.*.name'            => ['required', 'string', 'max:25'],
        ];

        if ($isPizzaClass) {
            $rules['sizes.*.slice_count'] = ['required', 'integer', 'min:1', 'max:99'];
            $rules['sizes.*.flavors_allowed'] = ['required', 'integer', 'min:1', 'max:10'];
        } else {
            $rules['sizes.*.slice_count'] = ['nullable'];
            $rules['sizes.*.flavors_allowed'] = ['nullable'];
        }

        $payload = $request->validate($rules);

        foreach ($payload['sizes'] as $sizeData) {
            /** @var PizzaSizeTemplate|null $template */
            $template = PizzaSizeTemplate::query()
                ->where('id', (int) $sizeData['id'])
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->where('catalog_class_id', $classId)
                ->first();

            if ($template === null) {
                continue;
            }

            $sortOrder = (int) $template->sort_order;

            if ($isPizzaClass && ! array_key_exists($sortOrder, self::PIZZA_SIZE_RULES)) {
                continue;
            }

            if (! $isPizzaClass && ! array_key_exists($sortOrder, self::NON_PIZZA_SIZE_RULES)) {
                continue;
            }

            $useClass = (bool) $sizeData['use_class'];
            $newName  = trim((string) $sizeData['name']);

            if ($isPizzaClass) {
                $updates = [
                    'name'            => $newName !== '' ? $newName : self::PIZZA_SIZE_RULES[$sortOrder]['default_name'],
                    'active'          => $useClass,
                    'slice_count'     => (int) $sizeData['slice_count'],
                    'flavors_allowed' => (int) $sizeData['flavors_allowed'],
                ];
            } else {
                $updates = [
                    'name'            => $newName !== '' ? $newName : self::NON_PIZZA_SIZE_RULES[$sortOrder]['default_name'],
                    'active'          => $useClass,
                    'slice_count'     => null,
                    'flavors_allowed' => null,
                ];
            }

            $template->forceFill($updates)->save();
        }

        return response()->json([
            'message' => $isPizzaClass
                ? 'Tamanhos de pizza atualizados com sucesso.'
                : 'Tamanhos da classe atualizados com sucesso.',
        ]);
    }

    private function syncPizzaClassTemplates(int $organizationId, int $unitId, int $classId): void
    {
        $templates = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $classId)
            ->get();

        foreach (self::PIZZA_SIZE_RULES as $sortOrder => $rule) {
            /** @var PizzaSizeTemplate|null $template */
            $template = $templates->first(static fn(PizzaSizeTemplate $item): bool => (int) $item->sort_order === $sortOrder);

            if ($template === null) {
                PizzaSizeTemplate::query()->create([
                    'organization_id' => $organizationId,
                    'unit_id'         => $unitId,
                    'catalog_class_id' => $classId,
                    'name'            => $rule['default_name'],
                    'slice_count'     => (int) $rule['slice_count'],
                    'flavors_allowed' => (int) $rule['flavors_allowed'],
                    'sort_order'      => $sortOrder,
                    'active'          => true,
                ]);

                continue;
            }

            // Preserva nome customizado e active; só garante sort_order correto.
            $template->forceFill(['sort_order' => $sortOrder])->save();
        }

        PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $classId)
            ->whereNotIn('sort_order', array_keys(self::PIZZA_SIZE_RULES))
            ->update(['active' => false]);
    }

    private function syncNonPizzaClassTemplates(int $organizationId, int $unitId, int $classId): void
    {
        if ($classId === 1) {
            return;
        }

        $templates = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $classId)
            ->get();

        foreach (self::NON_PIZZA_SIZE_RULES as $sortOrder => $rule) {
            /** @var PizzaSizeTemplate|null $template */
            $template = $templates->first(static fn(PizzaSizeTemplate $item): bool => (int) $item->sort_order === $sortOrder);

            if ($template === null) {
                PizzaSizeTemplate::query()->create([
                    'organization_id' => $organizationId,
                    'unit_id' => $unitId,
                    'catalog_class_id' => $classId,
                    'name' => $rule['default_name'],
                    'slice_count' => null,
                    'flavors_allowed' => null,
                    'sort_order' => $sortOrder,
                    'active' => (bool) ($rule['default_active'] ?? false),
                ]);

                continue;
            }

            $updates = [
                'sort_order' => $sortOrder,
                'name' => $rule['default_name'],
                'active' => (bool) ($rule['default_active'] ?? false),
            ];

            $template->forceFill($updates)->save();
        }

        PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('catalog_class_id', $classId)
            ->whereNotIn('sort_order', array_keys(self::NON_PIZZA_SIZE_RULES))
            ->update(['active' => false]);
    }
}
