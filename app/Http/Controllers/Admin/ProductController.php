<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductAdditionalRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\CatalogClass;
use App\Models\PizzaSizeTemplate;
use App\Models\Product;
use App\Models\ProductAdditional;
use App\Services\AdminProductService;
use App\Services\CatalogSetupService;
use App\Services\SkuGeneratorService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ProductController extends Controller
{
    public function __construct(
        private readonly AdminProductService $adminProductService,
        private readonly CatalogSetupService $catalogSetupService,
        private readonly SkuGeneratorService $skuGeneratorService,
    ) {}

    public function index(Request $request, TenantContext $tenantContext): View
    {
        $q = $request->string('q')->toString();
        $active = $request->input('active');
        $classSlug = $request->string('class')->toString();

        $products = $this->adminProductService->list([
            'q' => $q,
            'active' => $active,
            'class_slug' => $classSlug,
        ], $tenantContext->organizationId(), $tenantContext->unitId());

        $catalogClasses = CatalogClass::tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('adm.produtos.index', compact('products', 'q', 'active', 'classSlug', 'catalogClasses'));
    }

    public function create(Request $request, TenantContext $tenantContext): View
    {
        return view('adm.produtos.create', $this->productCreateViewData($tenantContext, $request));
    }

    public function store(StoreProductRequest $request, TenantContext $tenantContext): \Symfony\Component\HttpFoundation\Response
    {
        $data = $request->safe()->except(['sizes', 'extras', 'extra_category_ids']);
        $sizes = $this->normalizeSizes($request->input('sizes', []));
        $extras = (array) $request->input('extras', []);
        $extraCategoryIds = array_values(array_map(static fn($value): int => (int) $value, (array) $request->input('extra_category_ids', [])));

        try {
            $product = $this->adminProductService->create(
                $data,
                $request->file('image'),
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
                $sizes,
                $extras,
                $extraCategoryIds,
            );

            $submissionReport = $this->buildSubmissionReport($request, $tenantContext, 'sucesso', [
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'image_path' => $product->image_path,
                ],
            ]);

            session()->put('adm.products.last_submission_report', $submissionReport);
            session()->put('adm.products.last_success_message', "Produto {$product->name} criado com sucesso!");
            session()->forget(['adm.products.last_error_message', 'adm.products.last_debug_error']);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Produto {$product->name} criado com sucesso!",
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'slug' => $product->slug,
                    ],
                ], 201);
            }

            return response()->view('adm.produtos.create', array_merge(
                $this->productCreateViewData($tenantContext, $request),
                [
                    'successMessage' => "Produto {$product->name} criado com sucesso!",
                    'createdProduct' => $product,
                    'submissionReport' => $submissionReport,
                ]
            ), 201);
        } catch (\Throwable $e) {
            Log::error('Erro ao criar produto', [
                'exception' => $e::class,
                'error' => $e->getMessage(),
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
                'has_image' => $request->hasFile('image'),
                'payload' => $request->except(['image']),
            ]);

            $submissionReport = $this->buildSubmissionReport($request, $tenantContext, 'erro', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => basename($e->getFile()) . ':' . $e->getLine(),
            ]);

            session()->put('adm.products.last_submission_report', $submissionReport);
            session()->put('adm.products.last_error_message', 'Não foi possível criar o produto.');
            session()->put('adm.products.last_debug_error', $this->formatDiagnosticMessage($e));
            session()->forget('adm.products.last_success_message');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não foi possível criar o produto.',
                ], 500);
            }

            return response()->view('adm.produtos.create', array_merge(
                $this->productCreateViewData($tenantContext, $request),
                [
                    'errorMessage' => 'Não foi possível criar o produto.',
                    'debugError' => $this->formatDiagnosticMessage($e),
                    'submissionReport' => $submissionReport,
                ]
            ), 422);
        }
    }

    public function storeAdditionals(StoreProductAdditionalRequest $request, TenantContext $tenantContext): \Symfony\Component\HttpFoundation\Response
    {
        $extras = (array) $request->input('extras', []);
        $extraSubclassIds = array_values(array_map(static fn($value): int => (int) $value, (array) $request->input('extra_subclass_ids', [])));

        try {
            $this->adminProductService->storeAdditionals(
                $extras,
                $extraSubclassIds,
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
            );

            $submissionReport = $this->buildSubmissionReport($request, $tenantContext, 'sucesso', [
                'additionals' => [
                    'catalog_subclass_ids' => $extraSubclassIds,
                    'total_rows' => collect($extras)->sum(static fn($rows) => is_array($rows) ? count($rows) : 0),
                ],
            ]);

            session()->put('adm.products.last_submission_report', $submissionReport);
            session()->put('adm.products.last_success_message', 'Adicionais salvos com sucesso!');
            session()->forget(['adm.products.last_error_message', 'adm.products.last_debug_error']);

            return response()->view('adm.produtos.create', array_merge(
                $this->productCreateViewData($tenantContext, $request),
                [
                    'successMessage' => 'Adicionais salvos com sucesso!',
                    'submissionReport' => $submissionReport,
                ]
            ), 201);
        } catch (\Throwable $e) {
            Log::error('Erro ao salvar adicionais', [
                'exception' => $e::class,
                'error' => $e->getMessage(),
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
                'payload' => $request->except(['_token']),
            ]);

            $submissionReport = $this->buildSubmissionReport($request, $tenantContext, 'erro', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => basename($e->getFile()) . ':' . $e->getLine(),
            ]);

            session()->put('adm.products.last_submission_report', $submissionReport);
            session()->put('adm.products.last_error_message', 'Não foi possível salvar os adicionais.');
            session()->put('adm.products.last_debug_error', $this->formatDiagnosticMessage($e));
            session()->forget('adm.products.last_success_message');

            return response()->view('adm.produtos.create', array_merge(
                $this->productCreateViewData($tenantContext, $request),
                [
                    'errorMessage' => 'Não foi possível salvar os adicionais.',
                    'debugError' => $this->formatDiagnosticMessage($e),
                    'submissionReport' => $submissionReport,
                ]
            ), 422);
        }
    }

    public function edit(Product $produto, Request $request, TenantContext $tenantContext): View
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $this->catalogSetupService->ensureDefaults($organizationId, $unitId);

        $classes = CatalogClass::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->when($this->isBeverageProduct($produto), function ($query): void {
                $query->where('slug', 'bebidas');
            }, function ($query): void {
                $query->where('slug', '!=', 'bebidas');
            })
            ->with([
                'subclasses' => fn($query) => $query->where('active', true)->orderBy('sort_order')->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $pizzaSizeRows = $produto->sizes()
            ->where('active', true)
            ->get()
            ->map(static function ($size): array {
                return [
                    'name' => (string) $size->name,
                    'type' => (string) ($size->type ?? ''),
                    'slice_count' => $size->slice_count === null ? '' : (string) $size->slice_count,
                    'diameter_cm' => $size->diameter_cm === null ? '' : number_format((float) $size->diameter_cm, 2, '.', ''),
                    'flavors_allowed' => $size->flavors_allowed === null ? '' : (string) $size->flavors_allowed,
                    'price' => number_format((float) $size->price, 2, '.', ''),
                ];
            })
            ->all();

        $sizeTemplatesByClass = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->whereNotNull('catalog_class_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy(static fn(PizzaSizeTemplate $size): string => (string) $size->catalog_class_id)
            ->map(static function ($items): array {
                return $items->map(static function (PizzaSizeTemplate $size): array {
                    return [
                        'name' => trim((string) $size->name),
                        'type' => (string) ($size->type ?? ''),
                        'slice_count' => $size->slice_count === null ? '' : (string) $size->slice_count,
                        'diameter_cm' => $size->diameter_cm === null ? '' : number_format((float) $size->diameter_cm, 2, '.', ''),
                        'flavors_allowed' => $size->flavors_allowed === null ? '' : (string) $size->flavors_allowed,
                        'price' => '',
                    ];
                })->values()->all();
            })
            ->all();

        // --- Dados Alpine.js (movidos da view para respeitar o frontend-contract) ---

        $oldPizzaSizes = $request->old('sizes', $pizzaSizeRows);

        if (!is_array($oldPizzaSizes)) {
            $oldPizzaSizes = [];
        }

        $normalizedPizzaSizes = array_values(array_filter(array_map(static function ($row): ?array {
            if (!is_array($row)) {
                return null;
            }

            $name           = trim((string) ($row['name'] ?? ''));
            $type           = trim((string) ($row['type'] ?? ''));
            $sliceCount     = trim((string) ($row['slice_count'] ?? ''));
            $diameterCm     = trim((string) ($row['diameter_cm'] ?? ''));
            $flavorsAllowed = trim((string) ($row['flavors_allowed'] ?? ''));
            $price          = trim((string) ($row['price'] ?? ''));

            if ($name === '' && $type === '' && $sliceCount === '' && $diameterCm === '' && $flavorsAllowed === '' && $price === '') {
                return null;
            }

            return [
                'name'            => $name,
                'type'            => $type,
                'slice_count'     => $sliceCount,
                'diameter_cm'     => $diameterCm,
                'flavors_allowed' => $flavorsAllowed,
                'price'           => $price,
            ];
        }, $oldPizzaSizes)));

        $normalizedSizeTemplatesByClass = collect($sizeTemplatesByClass)
            ->mapWithKeys(static function ($rows, $classId): array {
                $normalizedRows = collect(is_array($rows) ? $rows : [])
                    ->map(static fn($row): array => [
                        'name'            => trim((string) ($row['name'] ?? '')),
                        'type'            => trim((string) ($row['type'] ?? '')),
                        'slice_count'     => trim((string) ($row['slice_count'] ?? '')),
                        'diameter_cm'     => trim((string) ($row['diameter_cm'] ?? '')),
                        'flavors_allowed' => trim((string) ($row['flavors_allowed'] ?? '')),
                        'price'           => trim((string) ($row['price'] ?? '')),
                    ])
                    ->filter(static fn(array $row): bool => $row['name'] !== '')
                    ->values()
                    ->all();

                return [(string) $classId => $normalizedRows];
            })
            ->all();

        $selectedClassId = (string) $request->old('catalog_class_id', $produto->catalog_class_id);

        if ($normalizedPizzaSizes === [] && $selectedClassId !== '') {
            $normalizedPizzaSizes = $normalizedSizeTemplatesByClass[$selectedClassId] ?? [];
        }

        $classSlugById = $classes
            ->mapWithKeys(static fn($class): array => [(string) $class->id => (string) $class->slug])
            ->all();

        $currentEditImageSource = (string) $request->old(
            'image_source',
            $produto->image_path ? 'upload' : ($produto->image_url ? 'url' : 'none')
        );

        $currentEditPreview = ($request->old('image_url', $produto->cover_url) ?: 'https://picsum.photos/seed/placeholder/640/640');

        return view('adm.produtos.edit', [
            'product'                       => $produto,
            'classes'                       => $classes,
            'pizzaSizes'                    => $pizzaSizeRows,
            'sizeTemplatesByClass'          => $sizeTemplatesByClass,
            'normalizedPizzaSizes'          => $normalizedPizzaSizes,
            'normalizedSizeTemplatesByClass' => $normalizedSizeTemplatesByClass,
            'selectedClassId'               => $selectedClassId,
            'classSlugById'                 => $classSlugById,
            'currentEditImageSource'        => $currentEditImageSource,
            'currentEditPreview'            => $currentEditPreview,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $produto, TenantContext $tenantContext): RedirectResponse
    {
        $data = $request->safe()->except(['sizes']);
        $sizes = $this->normalizeSizes($request->input('sizes', []));

        try {
            $this->adminProductService->update(
                $produto,
                $data,
                $request->file('image'),
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
                $sizes,
            );

            return redirect()
                ->route('adm.produtos.edit', $produto)
                ->with('success', 'Produto atualizado com sucesso!');
        } catch (\Throwable $e) {
            Log::error('Erro ao atualizar produto', [
                'product_id' => $produto->id,
                'exception' => $e::class,
                'error' => $e->getMessage(),
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
                'has_image' => $request->hasFile('image'),
                'payload' => $request->except(['image']),
            ]);
            return back()
                ->with('error', 'Não foi possível atualizar o produto.')
                ->with('debug_error', $this->formatDiagnosticMessage($e))
                ->withInput();
        }
    }

    public function destroy(Product $produto, TenantContext $tenantContext): RedirectResponse
    {
        try {
            $this->adminProductService->delete(
                $produto,
                $tenantContext->organizationId(),
                $tenantContext->unitId()
            );

            return redirect()
                ->route('adm.produtos.index')
                ->with('success', 'Produto removido com sucesso.');
        } catch (\Throwable $e) {
            Log::error('Erro ao remover produto', ['product_id' => $produto->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Não foi possível remover o produto.');
        }
    }

    /**
     * @param array<int|string, mixed> $rawSizes
     * @return array<int, array{name:string,slice_count:?int,diameter_cm:?float,flavors_allowed:?int,price:?float}>
     */
    private function normalizeSizes(array $rawSizes): array
    {
        $normalized = [];

        foreach (array_values($rawSizes) as $row) {
            if (!is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $sliceCount = $this->nullableInt($row['slice_count'] ?? null);
            $diameterCm = $this->nullableFloat($row['diameter_cm'] ?? null);
            $flavorsAllowed = $this->nullableInt($row['flavors_allowed'] ?? null);
            $price = $this->nullableFloat($row['price'] ?? null);

            if ($name === '' && $sliceCount === null && $diameterCm === null && $flavorsAllowed === null && $price === null) {
                continue;
            }

            $normalized[] = [
                'name' => $name,
                'slice_count' => $sliceCount,
                'diameter_cm' => $diameterCm,
                'flavors_allowed' => $flavorsAllowed,
                'price' => $price,
            ];
        }

        return $normalized;
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function isBeverageProduct(Product $product): bool
    {
        return CatalogClass::query()
            ->whereKey($product->catalog_class_id)
            ->value('slug') === 'bebidas';
    }

    /**
     * @return array<string, mixed>
     */
    private function productCreateViewData(TenantContext $tenantContext, Request $request): array
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $this->catalogSetupService->ensureDefaults($organizationId, $unitId);

        $classes = CatalogClass::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->where('slug', '!=', 'bebidas')
            ->with([
                'subclasses' => fn($query) => $query->where('active', true)->orderBy('sort_order')->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $storedAdditionals = ProductAdditional::query()
            ->tenant($organizationId, $unitId)
            ->where('active', true)
            ->orderBy('catalog_class_id')
            ->orderBy('catalog_subclass_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['catalog_class_id', 'catalog_subclass_id', 'name', 'price'])
            ->groupBy(fn(ProductAdditional $additional): string => (string) $additional->catalog_subclass_id)
            ->map(static function ($items): array {
                return $items->map(static function (ProductAdditional $additional): array {
                    return [
                        'name' => (string) $additional->name,
                        'price' => number_format((float) $additional->price, 2, '.', ''),
                    ];
                })->values()->all();
            })
            ->all();

        $sizeTemplatesByClass = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->whereNotNull('catalog_class_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy(static fn(PizzaSizeTemplate $size): string => (string) $size->catalog_class_id)
            ->map(static function ($items): array {
                return $items->map(static function (PizzaSizeTemplate $size): array {
                    return [
                        'name' => trim((string) $size->name),
                        'type' => (string) ($size->type ?? ''),
                        'slice_count' => $size->slice_count === null ? '' : (string) $size->slice_count,
                        'diameter_cm' => $size->diameter_cm === null ? '' : number_format((float) $size->diameter_cm, 2, '.', ''),
                        'flavors_allowed' => $size->flavors_allowed === null ? '' : (string) $size->flavors_allowed,
                    ];
                })->values()->all();
            })
            ->all();

        // --- Dados Alpine.js (movidos da view para respeitar o frontend-contract) ---

        $extraCategoryOptions = $classes
            ->map(static fn($class): array => [
                'value' => (string) $class->id,
                'label' => (string) $class->name,
            ])
            ->values()
            ->all();

        $extraSubclassOptions = $classes
            ->flatMap(static fn($class) => collect($class->subclasses ?? [])->map(
                static fn($subclass): array => [
                    'value'      => (string) $subclass->id,
                    'label'      => (string) $subclass->name,
                    'classValue' => (string) $class->id,
                    'classLabel' => (string) $class->name,
                ]
            ))
            ->values()
            ->all();

        $extraSubclassOptionsByClass = collect($extraSubclassOptions)
            ->groupBy(static fn(array $option): string => (string) ($option['classValue'] ?? ''))
            ->map(static fn($items): array => collect($items)->values()->all())
            ->all();

        $categoryLabelById = collect($extraCategoryOptions)
            ->mapWithKeys(static fn(array $option): array => [
                (string) ($option['value'] ?? '') => (string) ($option['label'] ?? ''),
            ])
            ->all();

        $subclassLabelById = collect($extraSubclassOptions)
            ->mapWithKeys(static fn(array $option): array => [
                (string) ($option['value'] ?? '') => trim(((string) ($option['classLabel'] ?? '')) . ' • ' . ((string) ($option['label'] ?? ''))),
            ])
            ->all();

        $defaultExtraCategory = (string) (data_get($extraCategoryOptions, '0.value') ?? '');
        $defaultExtraSubclass = (string) (collect($extraSubclassOptions)->firstWhere('classValue', $defaultExtraCategory)['value'] ?? '');

        $oldExtras   = $request->old('extras', $request->input('extras', []));
        $storedExtras = $storedAdditionals;

        $normalizedExtras = collect($extraSubclassOptions)
            ->mapWithKeys(static function (array $option) use ($oldExtras, $storedExtras): array {
                $subclass = (string) ($option['value'] ?? '');
                $rows = data_get($oldExtras, $subclass, data_get($storedExtras, $subclass, []));

                if (!is_array($rows)) {
                    $rows = [];
                }

                $normalizedRows = array_values(array_filter(array_map(static function ($row): ?array {
                    if (!is_array($row)) {
                        return null;
                    }

                    $name  = trim((string) ($row['name'] ?? ''));
                    $price = trim((string) ($row['price'] ?? ''));

                    if ($name === '' && $price === '') {
                        return null;
                    }

                    return ['name' => $name, 'price' => $price];
                }, $rows)));

                return [$subclass => $normalizedRows];
            })
            ->all();

        $oldPizzaSizes = $request->old('sizes', $request->input('sizes', []));

        if (!is_array($oldPizzaSizes)) {
            $oldPizzaSizes = [];
        }

        $normalizedPizzaSizes = array_values(array_filter(array_map(static function ($row): ?array {
            if (!is_array($row)) {
                return null;
            }

            $name          = trim((string) ($row['name'] ?? ''));
            $type          = trim((string) ($row['type'] ?? ''));
            $sliceCount    = trim((string) ($row['slice_count'] ?? ''));
            $diameterCm    = trim((string) ($row['diameter_cm'] ?? ''));
            $flavorsAllowed = trim((string) ($row['flavors_allowed'] ?? ''));

            if ($name === '' && $type === '' && $sliceCount === '' && $diameterCm === '' && $flavorsAllowed === '') {
                return null;
            }

            return [
                'name'            => $name,
                'type'            => $type,
                'slice_count'     => $sliceCount,
                'diameter_cm'     => $diameterCm,
                'flavors_allowed' => $flavorsAllowed,
                'price'           => trim((string) ($row['price'] ?? '')),
                'locked'          => trim((string) ($row['price'] ?? '')) !== '',
            ];
        }, $oldPizzaSizes)));

        $normalizedSizeTemplatesByClass = collect($sizeTemplatesByClass)
            ->mapWithKeys(static function ($rows, $classId): array {
                $normalizedRows = collect(is_array($rows) ? $rows : [])
                    ->map(static fn($row): array => [
                        'name'            => trim((string) ($row['name'] ?? '')),
                        'type'            => trim((string) ($row['type'] ?? '')),
                        'slice_count'     => trim((string) ($row['slice_count'] ?? '')),
                        'diameter_cm'     => trim((string) ($row['diameter_cm'] ?? '')),
                        'flavors_allowed' => trim((string) ($row['flavors_allowed'] ?? '')),
                        'price'           => trim((string) ($row['price'] ?? '')),
                        'locked'          => trim((string) ($row['price'] ?? '')) !== '',
                    ])
                    ->filter(static fn(array $row): bool => $row['name'] !== '')
                    ->values()
                    ->all();

                return [(string) $classId => $normalizedRows];
            })
            ->all();

        $selectedClassId = (string) $request->old('catalog_class_id', $request->input('catalog_class_id'));

        if ($normalizedPizzaSizes === [] && $selectedClassId !== '') {
            $normalizedPizzaSizes = $normalizedSizeTemplatesByClass[$selectedClassId] ?? [];
        }

        $classSlugById = $classes
            ->mapWithKeys(static fn($class): array => [(string) $class->id => (string) $class->slug])
            ->all();

        $isPizzaClassById = collect($classSlugById)
            ->mapWithKeys(static fn(string $slug, string $classId): array => [
                $classId => in_array($slug, ['pizza', 'pizzas'], true),
            ])
            ->all();

        $isSizeClassSelectedById = collect($classSlugById)
            ->mapWithKeys(static fn(string $slug, string $classId): array => [
                $classId => $slug !== '' && $slug !== 'bebidas',
            ])
            ->all();

        $selectedCreateCard = $request->input('card') === 'extras' ? 'extras' : 'products';

        return [
            'classes'                       => $classes,
            'storedAdditionals'             => $storedAdditionals,
            'sizeTemplatesByClass'          => $sizeTemplatesByClass,
            'nextSku'                       => $this->skuGeneratorService->generateNextSku($organizationId, $unitId),
            'submissionReport'              => session('adm.products.last_submission_report'),
            'successMessage'                => session('adm.products.last_success_message'),
            'errorMessage'                  => session('adm.products.last_error_message'),
            'debugError'                    => session('adm.products.last_debug_error'),
            'selectedCreateCard'            => $selectedCreateCard,
            'extraCategoryOptions'          => $extraCategoryOptions,
            'extraSubclassOptions'          => $extraSubclassOptions,
            'extraSubclassOptionsByClass'   => $extraSubclassOptionsByClass,
            'categoryLabelById'             => $categoryLabelById,
            'subclassLabelById'             => $subclassLabelById,
            'defaultExtraCategory'          => $defaultExtraCategory,
            'defaultExtraSubclass'          => $defaultExtraSubclass,
            'normalizedExtras'              => $normalizedExtras,
            'normalizedPizzaSizes'          => $normalizedPizzaSizes,
            'normalizedSizeTemplatesByClass' => $normalizedSizeTemplatesByClass,
            'classSlugById'                 => $classSlugById,
            'isPizzaClassById'              => $isPizzaClassById,
            'isSizeClassSelectedById'       => $isSizeClassSelectedById,
            'selectedClassId'               => $selectedClassId,
        ];
    }

    private function formatDiagnosticMessage(\Throwable $e): string
    {
        $message = trim($e->getMessage()) !== '' ? $e->getMessage() : 'Erro sem mensagem retornada.';

        return implode("\n", [
            'Ambiente: ' . app()->environment(),
            'Exceção: ' . $e::class,
            'Mensagem: ' . $message,
            'Origem: ' . basename($e->getFile()) . ':' . $e->getLine(),
        ]);
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private function buildSubmissionReport(Request $request, TenantContext $tenantContext, string $status, array $extra = []): array
    {
        $defaultConnection = (string) config('database.default');
        $databaseConfig = (array) config("database.connections.{$defaultConnection}", []);

        $databaseStatus = [
            'reachable' => false,
        ];

        try {
            Product::query()->getConnection()->getPdo();
            $databaseStatus['reachable'] = true;
        } catch (\Throwable $databaseException) {
            $databaseStatus['ping_error'] = $databaseException->getMessage();
        }

        return array_merge([
            'timestamp' => now()->format('d/m/Y H:i:s'),
            'status' => $status,
            'environment' => app()->environment(),
            'request' => [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'has_image' => $request->hasFile('image'),
                'payload' => $request->except(['_token', 'image']),
            ],
            'tenant' => [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
            ],
            'database' => [
                'connection' => $defaultConnection,
                'host' => $databaseConfig['host'] ?? null,
                'port' => $databaseConfig['port'] ?? null,
                'database' => $databaseConfig['database'] ?? null,
                'status' => $databaseStatus,
            ],
        ], $extra);
    }
}
