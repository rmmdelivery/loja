<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\CatalogClass;
use App\Models\Product;
use App\Services\AdminProductService;
use App\Services\CatalogSetupService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ProductController extends Controller
{
    public function __construct(
        private readonly AdminProductService $adminProductService,
        private readonly CatalogSetupService $catalogSetupService,
    )
    {
    }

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
        $data = $request->safe()->except(['sizes']);
        $sizes = $this->normalizeSizes($request->input('sizes', []));

        try {
            $product = $this->adminProductService->create(
                $data,
                $request->file('image'),
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
                $sizes,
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
                'subclasses' => fn ($query) => $query->where('active', true)->orderBy('sort_order')->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $sizePrices = $produto->sizes()
            ->where('active', true)
            ->pluck('price', 'slug')
            ->map(fn ($price) => (string) $price)
            ->toArray();

        return view('adm.produtos.edit', [
            'product' => $produto,
            'classes' => $classes,
            'sizePrices' => $sizePrices,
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
     * @param array<string, mixed> $rawSizes
     * @return array<string, float>
     */
    private function normalizeSizes(array $rawSizes): array
    {
        $normalized = [];

        foreach (['broto', 'normal', 'gigante'] as $code) {
            $value = $rawSizes[$code] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $normalized[$code] = (float) $value;
        }

        return $normalized;
    }

    private function isBeverageProduct(Product $product): bool
    {
        return CatalogClass::query()
            ->whereKey($product->catalog_class_id)
            ->value('slug') === 'bebidas';
    }

    /**
     * @return array{classes: \Illuminate\Database\Eloquent\Collection<int, CatalogClass>}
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
                'subclasses' => fn ($query) => $query->where('active', true)->orderBy('sort_order')->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return [
            'classes' => $classes,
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
            DB::connection()->getPdo();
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
