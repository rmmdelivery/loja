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

        return view('adm.produtos.index', compact('products', 'q', 'active', 'classSlug'));
    }

    public function create(Request $request, TenantContext $tenantContext): View
    {
        return view('adm.produtos.create', $this->productCreateViewData($tenantContext));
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

            return response()->view('adm.produtos.create', array_merge(
                $this->productCreateViewData($tenantContext),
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

            return response()->view('adm.produtos.create', array_merge(
                $this->productCreateViewData($tenantContext),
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
                $this->productCreateViewData($tenantContext),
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
                $this->productCreateViewData($tenantContext),
                [
                    'errorMessage' => 'Não foi possível salvar os adicionais.',
                    'debugError' => $this->formatDiagnosticMessage($e),
                    'submissionReport' => $submissionReport,
                ]
            ), 422);
        }
    }

    public function edit(Product $produto, TenantContext $tenantContext): View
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

        return view('adm.produtos.edit', [
            'product' => $produto,
            'classes' => $classes,
            'pizzaSizes' => $pizzaSizeRows,
            'sizeTemplatesByClass' => $sizeTemplatesByClass,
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
     * @return array{classes: \Illuminate\Database\Eloquent\Collection<int, CatalogClass>, storedAdditionals: array<string, array<int, array{name: string, price: string}>>, sizeTemplatesByClass: array<string, array<int, array{name: string, slice_count: string, diameter_cm: string, flavors_allowed: string}>>}
     */
    private function productCreateViewData(TenantContext $tenantContext): array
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

        return [
            'classes' => $classes,
            'storedAdditionals' => $storedAdditionals,
            'sizeTemplatesByClass' => $sizeTemplatesByClass,
            'nextSku' => $this->skuGeneratorService->generateNextSku($organizationId, $unitId),
            'submissionReport' => session('adm.products.last_submission_report'),
            'successMessage' => session('adm.products.last_success_message'),
            'errorMessage' => session('adm.products.last_error_message'),
            'debugError' => session('adm.products.last_debug_error'),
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
