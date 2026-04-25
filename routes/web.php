<?php

use Illuminate\Support\Facades\Route;
use App\Models\Product;
use App\Models\ProductAdditional;
use App\Models\Beverage;
use App\Models\CatalogClass;
use App\Models\DailyPromotion;
use App\Services\CartService;
use App\Support\Tenancy\TenantContext;

// Controllers públicos/cliente
use App\Http\Controllers\Store\ProductPublicController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\PizzaBuilderController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\GuestCheckoutController;
use App\Http\Controllers\Store\PaymentController;
use App\Http\Controllers\Store\BeverageSelectionController;
use App\Http\Controllers\Store\ProductImageController;
use App\Http\Controllers\Store\BeverageImageController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;

// Controllers administrativos/gestão
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\BeverageBarcodeLookupController;
use App\Http\Controllers\Admin\CatalogStructureController;
use App\Http\Controllers\Admin\GlobalBeverageController;
use App\Http\Controllers\Admin\BeverageController;
use App\Http\Controllers\Admin\DailyPromotionController;
use App\Http\Controllers\Admin\DeliverySettingsController;
use App\Http\Controllers\Admin\MercadoPagoOAuthController;
use App\Http\Controllers\Admin\PizzaBuilderImageSettingsController;
use App\Http\Controllers\Admin\PizzaSizeLibraryController;
use App\Http\Controllers\Admin\SaasOrganizationController;
use App\Http\Controllers\Webhooks\MercadoPagoWebhookController;
use App\Http\Controllers\Gerente\OrderController as ManagerOrderController;
use App\Http\Controllers\Gerente\ReportController;
use App\Http\Controllers\Manager\UnitAllocationController;
use App\Http\Controllers\Manager\UnitController as ManagerUnitController;
use App\Http\Controllers\Manager\UserController as ManagerUserController;

// Perfil/conta
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\Auth\FirstAccessPasswordController;

// Dashboard central (ADM + GERENTE)
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Páginas iniciais / Welcome
|--------------------------------------------------------------------------
*/

// Página inicial (home)
Route::get('/', function (TenantContext $tenantContext, CartService $cartService) {
    $organizationId = $tenantContext->organizationId();
    $unitId = $tenantContext->unitId();
    $welcomeCart = $cartService->getCart();
    $hasVisibleProductPrice = static function (Product $product): bool {
        if ($product->sizes->isNotEmpty()) {
            return $product->sizes->contains(static fn($size): bool => (float) $size->price > 0);
        }

        return (float) $product->price > 0;
    };

    if ($organizationId <= 0 || $unitId <= 0) {
        return view('welcome', [
            'produtos' => collect(),
            'categorias' => collect(),
            'bebidas' => collect(),
            'feedSections' => collect(),
            'productAdditionalsByClass' => [],
            'promotion' => null,
            'promoProduct' => null,
            'promoBeverage' => null,
            'welcomeCart' => $welcomeCart,
        ]);
    }

    $produtos = Product::query()
        ->tenant($organizationId, $unitId)
        ->where('active', true)
        ->with([
            'sizes' => fn($query) => $query
                ->where('active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
        ])
        ->latest()
        ->take(10000)
        ->get()
        ->filter($hasVisibleProductPrice)
        ->values();

    $bebidas = Beverage::where('active', true)
        ->where('organization_id', $organizationId)
        ->where('unit_id', $unitId)
        ->latest()
        ->take(10000)
        ->get();

    $productAdditionalsByClass = ProductAdditional::query()
        ->tenant($organizationId, $unitId)
        ->where('active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(['id', 'catalog_class_id', 'catalog_subclass_id', 'name', 'price'])
        ->groupBy(fn(ProductAdditional $additional): string => (string) $additional->catalog_class_id)
        ->map(
            fn($items) => $items
                ->groupBy(static fn(ProductAdditional $additional): string => (string) ($additional->catalog_subclass_id ?? 0))
                ->map(
                    static fn($subclassItems) => $subclassItems
                        ->map(static fn(ProductAdditional $additional): array => [
                            'id' => (int) $additional->id,
                            'name' => $additional->name,
                            'price' => (float) $additional->price,
                        ])
                        ->values()
                        ->all()
                )
                ->all()
        )
        ->all();

    $categorias = CatalogClass::query()
        ->tenant($organizationId, $unitId)
        ->where('active', true)
        ->where('slug', '!=', 'bebidas')
        ->whereIn(
            'id',
            Product::query()
                ->tenant($organizationId, $unitId)
                ->where('active', true)
                ->whereNotNull('catalog_class_id')
                ->select('catalog_class_id')
        )
        ->with([
            'subclasses' => fn($query) => $query
                ->where('active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
        ])
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(['id', 'name', 'slug']);

    $feedSections = $categorias->flatMap(function ($categoria) use ($produtos) {
        $productsByClass = $produtos
            ->where('catalog_class_id', $categoria->id)
            ->values();

        if ($productsByClass->isEmpty()) {
            return collect();
        }

        $knownSubclassIds = $categoria->subclasses
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        $sections = $categoria->subclasses
            ->map(function ($subclass) use ($productsByClass, $categoria) {
                $items = $productsByClass
                    ->where('catalog_subclass_id', $subclass->id)
                    ->values();

                if ($items->isEmpty()) {
                    return null;
                }

                return [
                    'category_id' => (string) $categoria->id,
                    'category_name' => $categoria->name,
                    'category_slug' => $categoria->slug,
                    'subclass_name' => $subclass->name,
                    'kind' => 'product',
                    'items' => $items,
                ];
            })
            ->filter();

        $otherItems = $productsByClass
            ->filter(fn($product) => ! in_array((int) ($product->catalog_subclass_id ?? 0), $knownSubclassIds, true))
            ->values();

        if ($otherItems->isNotEmpty()) {
            $sections->push([
                'category_id' => (string) $categoria->id,
                'category_name' => $categoria->name,
                'category_slug' => $categoria->slug,
                'subclass_name' => 'Outros',
                'kind' => 'product',
                'items' => $otherItems,
            ]);
        }

        return $sections->values();
    })->values();

    $uncategorizedProducts = $produtos
        ->whereNull('catalog_class_id')
        ->values();

    if ($uncategorizedProducts->isNotEmpty()) {
        $feedSections->prepend([
            'category_id' => 'sem-categoria',
            'category_name' => 'Destaques',
            'category_slug' => null,
            'subclass_name' => 'Produtos',
            'kind' => 'product',
            'items' => $uncategorizedProducts,
        ]);
    }

    if ($bebidas->isNotEmpty()) {
        $feedSections->push([
            'category_id' => 'bebidas',
            'category_name' => 'Bebidas',
            'category_slug' => 'bebidas',
            'subclass_name' => 'Bebidas',
            'kind' => 'beverage',
            'items' => $bebidas->values(),
        ]);
    }

    $promotion = DailyPromotion::query()
        ->where('organization_id', $organizationId)
        ->where('unit_id', $unitId)
        ->where('promotion_date', now()->toDateString())
        ->where('active', true)
        ->with([
            'products' => fn($query) => $query
                ->tenant($organizationId, $unitId)
                ->wherePivot('organization_id', $organizationId)
                ->wherePivot('unit_id', $unitId)
                ->where('active', true)
                ->with([
                    'sizes' => fn($sizeQuery) => $sizeQuery
                        ->where('active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id'),
                ]),
            'beverages' => fn($query) => $query
                ->tenant($organizationId, $unitId)
                ->wherePivot('organization_id', $organizationId)
                ->wherePivot('unit_id', $unitId)
                ->where('active', true),
        ])
        ->first();

    $promoProduct = $promotion?->products?->first();
    $promoBeverage = $promotion?->beverages?->first();
    $promoProductPriceSlug = null;

    if ($promotion?->combo_compare_price !== null && $promoProduct && $promoBeverage) {
        $targetProductPrice = (float) $promotion->combo_compare_price - (float) $promoBeverage->price;

        $matchedSize = $promoProduct->sizes
            ->first(static fn($size) => abs((float) $size->price - $targetProductPrice) < 0.01);

        $promoProductPriceSlug = $matchedSize?->slug;
    }

    return view('welcome', compact('produtos', 'categorias', 'bebidas', 'feedSections', 'productAdditionalsByClass', 'promotion', 'promoProduct', 'promoBeverage', 'promoProductPriceSlug', 'welcomeCart'));
})->name('home')->middleware(['web', 'tenant.context']);

// Página Welcome para clientes após registro
Route::get('/welcome', function (TenantContext $tenantContext, CartService $cartService) {
    $welcomeCart = $cartService->getCart();
    $hasVisibleProductPrice = static function (Product $product): bool {
        if ($product->sizes->isNotEmpty()) {
            return $product->sizes->contains(static fn($size): bool => (float) $size->price > 0);
        }

        return (float) $product->price > 0;
    };

    $produtos = Product::query()
        ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
        ->where('active', true)
        ->with([
            'sizes' => fn($query) => $query
                ->where('active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
        ])
        ->latest()
        ->take(10000)
        ->get()
        ->filter($hasVisibleProductPrice)
        ->values();

    $bebidas = Beverage::where('active', true)
        ->where('organization_id', $tenantContext->organizationId())
        ->where('unit_id', $tenantContext->unitId())
        ->latest()
        ->take(10000)
        ->get();

    $productAdditionalsByClass = ProductAdditional::query()
        ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
        ->where('active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(['id', 'catalog_class_id', 'catalog_subclass_id', 'name', 'price'])
        ->groupBy(fn(ProductAdditional $additional): string => (string) $additional->catalog_class_id)
        ->map(
            fn($items) => $items
                ->groupBy(static fn(ProductAdditional $additional): string => (string) ($additional->catalog_subclass_id ?? 0))
                ->map(
                    static fn($subclassItems) => $subclassItems
                        ->map(static fn(ProductAdditional $additional): array => [
                            'id' => (int) $additional->id,
                            'name' => $additional->name,
                            'price' => (float) $additional->price,
                        ])
                        ->values()
                        ->all()
                )
                ->all()
        )
        ->all();

    $categorias = CatalogClass::query()
        ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
        ->where('active', true)
        ->where('slug', '!=', 'bebidas')
        ->whereIn(
            'id',
            Product::query()
                ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                ->where('active', true)
                ->whereNotNull('catalog_class_id')
                ->select('catalog_class_id')
        )
        ->with([
            'subclasses' => fn($query) => $query
                ->where('active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
        ])
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(['id', 'name', 'slug']);

    $feedSections = $categorias->flatMap(function ($categoria) use ($produtos) {
        $productsByClass = $produtos
            ->where('catalog_class_id', $categoria->id)
            ->values();

        if ($productsByClass->isEmpty()) {
            return collect();
        }

        $knownSubclassIds = $categoria->subclasses
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        $sections = $categoria->subclasses
            ->map(function ($subclass) use ($productsByClass, $categoria) {
                $items = $productsByClass
                    ->where('catalog_subclass_id', $subclass->id)
                    ->values();

                if ($items->isEmpty()) {
                    return null;
                }

                return [
                    'category_id' => (string) $categoria->id,
                    'category_name' => $categoria->name,
                    'category_slug' => $categoria->slug,
                    'subclass_name' => $subclass->name,
                    'kind' => 'product',
                    'items' => $items,
                ];
            })
            ->filter();

        $otherItems = $productsByClass
            ->filter(fn($product) => ! in_array((int) ($product->catalog_subclass_id ?? 0), $knownSubclassIds, true))
            ->values();

        if ($otherItems->isNotEmpty()) {
            $sections->push([
                'category_id' => (string) $categoria->id,
                'category_name' => $categoria->name,
                'category_slug' => $categoria->slug,
                'subclass_name' => 'Outros',
                'kind' => 'product',
                'items' => $otherItems,
            ]);
        }

        return $sections->values();
    })->values();

    $uncategorizedProducts = $produtos
        ->whereNull('catalog_class_id')
        ->values();

    if ($uncategorizedProducts->isNotEmpty()) {
        $feedSections->prepend([
            'category_id' => 'sem-categoria',
            'category_name' => 'Destaques',
            'category_slug' => null,
            'subclass_name' => 'Produtos',
            'kind' => 'product',
            'items' => $uncategorizedProducts,
        ]);
    }

    if ($bebidas->isNotEmpty()) {
        $feedSections->push([
            'category_id' => 'bebidas',
            'category_name' => 'Bebidas',
            'category_slug' => 'bebidas',
            'subclass_name' => 'Bebidas',
            'kind' => 'beverage',
            'items' => $bebidas->values(),
        ]);
    }

    $promotion = DailyPromotion::query()
        ->where('organization_id', $tenantContext->organizationId())
        ->where('unit_id', $tenantContext->unitId())
        ->where('promotion_date', now()->toDateString())
        ->where('active', true)
        ->with([
            'products' => fn($query) => $query
                ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                ->wherePivot('organization_id', $tenantContext->organizationId())
                ->wherePivot('unit_id', $tenantContext->unitId())
                ->where('active', true)
                ->with([
                    'sizes' => fn($sizeQuery) => $sizeQuery
                        ->where('active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id'),
                ]),
            'beverages' => fn($query) => $query
                ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                ->wherePivot('organization_id', $tenantContext->organizationId())
                ->wherePivot('unit_id', $tenantContext->unitId())
                ->where('active', true),
        ])
        ->first();

    $promoProduct = $promotion?->products?->first();
    $promoBeverage = $promotion?->beverages?->first();
    $promoProductPriceSlug = null;

    if ($promotion?->combo_compare_price !== null && $promoProduct && $promoBeverage) {
        $targetProductPrice = (float) $promotion->combo_compare_price - (float) $promoBeverage->price;

        $matchedSize = $promoProduct->sizes
            ->first(static fn($size) => abs((float) $size->price - $targetProductPrice) < 0.01);

        $promoProductPriceSlug = $matchedSize?->slug;
    }

    return view('welcome', compact('produtos', 'categorias', 'bebidas', 'feedSections', 'productAdditionalsByClass', 'promotion', 'promoProduct', 'promoBeverage', 'promoProductPriceSlug', 'welcomeCart'));
})->name('welcome');

/*
|--------------------------------------------------------------------------
| Autenticação (Laravel Breeze)
|--------------------------------------------------------------------------
*/
require __DIR__ . '/auth.php';

/*
|--------------------------------------------------------------------------
| Dashboard (APENAS gerente/adm)
| - Não usar Closure aqui. Sempre passar pelo controller para preencher os indicadores.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'tenant.context', 'role:adm|gerente'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/kds', [DashboardController::class, 'kds'])->name('dashboard.kds');
});

/*
|--------------------------------------------------------------------------
| Perfil (logado)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/primeiro-acesso/senha', [FirstAccessPasswordController::class, 'update'])->name('first-access.password.update');
    Route::get('/profile',  [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Áreas protegidas (cliente + staff)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'tenant.context'])->group(function () {

    // CLIENTE + STAFF
    Route::middleware('role:cliente|adm|gerente')->group(function () {

        // Pedidos do cliente
        Route::get('/pedidos',            [CustomerOrderController::class, 'index'])->name('cliente.pedidos.index');
        Route::post('/pedidos',           [CustomerOrderController::class, 'store'])->name('cliente.pedidos.store');
        Route::get('/pedidos/{pedido}',   [CustomerOrderController::class, 'show'])->name('cliente.pedidos.show');
        Route::get('/rastreio/{code}',    [CustomerOrderController::class, 'track'])->name('cliente.pedidos.track');
    });

    /*
    |--------------------------------------------------------------------------
    | ADM + GERENTE: catálogo e atalho para o dashboard central
    |--------------------------------------------------------------------------
    */
    Route::prefix('adm')->as('adm.')->middleware(['role:adm|gerente|desenvolvedor'])->group(function () {
        Route::get('/catalogo/estrutura', [CatalogStructureController::class, 'index'])
            ->name('catalogo.estrutura.index');
        Route::patch('/catalogo/estrutura/classes/order', [CatalogStructureController::class, 'reorderClasses'])
            ->middleware('role:gerente|desenvolvedor')
            ->name('catalogo.estrutura.classes.reorder');
        Route::patch('/catalogo/estrutura/classes/{class}/subclasses/order', [CatalogStructureController::class, 'reorderSubclasses'])
            ->middleware('role:gerente|desenvolvedor')
            ->name('catalogo.estrutura.subclasses.reorder');
    });

    Route::prefix('adm')->as('adm.')->middleware(['role:adm|gerente'])->group(function () {
        // Em vez de uma view própria, reaproveita o dashboard central
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/produtos/bebidas/lookup', BeverageBarcodeLookupController::class)
            ->name('produtos.bebidas.lookup');
        Route::post('/catalogo/estrutura/classes', [CatalogStructureController::class, 'storeClass'])
            ->name('catalogo.estrutura.classes.store');
        Route::delete('/catalogo/estrutura/classes/{id}', [CatalogStructureController::class, 'destroyClass'])
            ->name('catalogo.estrutura.classes.destroy');
        Route::post('/catalogo/estrutura/subclasses', [CatalogStructureController::class, 'storeSubclass'])
            ->name('catalogo.estrutura.subclasses.store');
        Route::delete('/catalogo/estrutura/subclasses/{id}', [CatalogStructureController::class, 'destroySubclass'])
            ->name('catalogo.estrutura.subclasses.destroy');

        Route::post('/produtos', [AdminProductController::class, 'store']);
        Route::post('/produtos/create', [AdminProductController::class, 'store'])
            ->name('produtos.store');
        Route::post('/produtos/adicionais', [AdminProductController::class, 'storeAdditionals'])
            ->name('produtos.additionals.store');
        Route::get('/produtos/tamanhos-pizza', [PizzaSizeLibraryController::class, 'index'])
            ->name('produtos.pizza-sizes.index');
        Route::post('/produtos/tamanhos-pizza', [PizzaSizeLibraryController::class, 'store'])
            ->name('produtos.pizza-sizes.store');
        Route::put('/produtos/tamanhos-pizza/{pizzaSizeTemplate}', [PizzaSizeLibraryController::class, 'update'])
            ->name('produtos.pizza-sizes.update');

        Route::resource('produtos', AdminProductController::class)
            ->except(['store'])
            ->parameters(['produtos' => 'produto'])
            ->names('produtos');

        Route::resource('bebidas', BeverageController::class)
            ->parameters(['bebidas' => 'bebida'])
            ->names('bebidas');

        Route::get('/catalogo/promocao-do-dia', [DailyPromotionController::class, 'edit'])
            ->name('promocoes.edit');
        Route::put('/catalogo/promocao-do-dia', [DailyPromotionController::class, 'update'])
            ->name('promocoes.update');

        Route::get('/configuracoes/entrega', [DeliverySettingsController::class, 'index'])
            ->name('entrega.index');
        Route::post('/configuracoes/entrega/endereco-loja', [DeliverySettingsController::class, 'upsertStoreAddress'])
            ->name('entrega.store-address.upsert');
        Route::post('/configuracoes/entrega/faixas', [DeliverySettingsController::class, 'storeZone'])
            ->name('entrega.zones.store');
        Route::patch('/configuracoes/entrega/faixas/{deliveryZone}', [DeliverySettingsController::class, 'updateZone'])
            ->name('entrega.zones.update');
        Route::delete('/configuracoes/entrega/faixas/{deliveryZone}', [DeliverySettingsController::class, 'destroyZone'])
            ->name('entrega.zones.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | GERENTE: usuários, pedidos, relatórios e atalho para o dashboard central
    |--------------------------------------------------------------------------
    */
    /*
    |--------------------------------------------------------------------------
    | ADM + GERENTE: catálogo SaaS de bebidas (consulta/importação)
    |--------------------------------------------------------------------------
    */
    Route::prefix('adm')->as('adm.')->middleware(['role:adm|gerente'])->group(function () {
        Route::get('/catalogo-global/bebidas', [GlobalBeverageController::class, 'index'])
            ->name('catalogo-global.bebidas.index');
        Route::post('/catalogo-global/bebidas/importar', [GlobalBeverageController::class, 'import'])
            ->name('catalogo-global.bebidas.import');
    });

    /*
    |--------------------------------------------------------------------------
    | DESENVOLVEDOR: manutenção do catálogo SaaS de bebidas
    |--------------------------------------------------------------------------
    */
    Route::prefix('adm')->as('adm.')->middleware(['role:desenvolvedor'])->group(function () {
        Route::get('/catalogo-global/bebidas/novo', [GlobalBeverageController::class, 'create'])
            ->name('catalogo-global.bebidas.create');
        Route::post('/catalogo-global/bebidas', [GlobalBeverageController::class, 'store'])
            ->name('catalogo-global.bebidas.store');

        Route::get('/pizza-builder/imagens', [PizzaBuilderImageSettingsController::class, 'index'])
            ->name('pizza-builder.images.index');
        Route::post('/pizza-builder/imagens', [PizzaBuilderImageSettingsController::class, 'update'])
            ->name('pizza-builder.images.update');

        Route::prefix('saas/organizations')->as('saas.organizations.')->group(function () {
            Route::get('/', [SaasOrganizationController::class, 'index'])->name('index');
            Route::post('/comissao/padrao', [SaasOrganizationController::class, 'updateDefaultCommission'])->name('commission.default');
            Route::post('/{organization}/comissao', [SaasOrganizationController::class, 'updateOrganizationCommission'])->name('commission.update');
        });
    });

    Route::prefix('gerente')->as('gerente.')->middleware(['role:adm|gerente'])->group(function () {
        // Em vez de uma view própria, reaproveita o dashboard central
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Gestão de usuários (somente gerente)
        Route::middleware(['role:gerente'])->group(function () {
            Route::get('/usuarios',          [ManagerUserController::class, 'index'])->name('usuarios.index');
            Route::post('/usuarios',         [ManagerUserController::class, 'store'])->name('usuarios.store');
            Route::patch('/usuarios/{user}', [ManagerUserController::class, 'update'])->name('usuarios.update');
            Route::get('/filiais',           [ManagerUnitController::class, 'index'])->name('filiais.index');
            Route::post('/filiais',          [ManagerUnitController::class, 'store'])->name('filiais.store');
            Route::post('/lotacao',          [UnitAllocationController::class, 'store'])->name('lotacao.store');
        });

        // Gestão de pedidos
        Route::get('/pedidos',           [ManagerOrderController::class, 'index'])->name('pedidos.index');
        Route::get('/pedidos/impressao/configuracao', [ManagerOrderController::class, 'printSettings'])->name('pedidos.print-settings');
        Route::post('/pedidos/impressao/configuracao', [ManagerOrderController::class, 'savePrintSettings'])->name('pedidos.print-settings.save');
        Route::post('/pedidos/reconciliar', [ManagerOrderController::class, 'reconcile'])->name('pedidos.reconcile');
        Route::get('/pedidos/{order}/extrato', [ManagerOrderController::class, 'receipt'])->name('pedidos.receipt');
        Route::patch('/pedidos/{order}', [ManagerOrderController::class, 'update'])->name('pedidos.update');

        // Relatórios (somente gerente)
        Route::prefix('relatorios')->as('relatorios.')->middleware(['role:gerente'])->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Produto (público)
|--------------------------------------------------------------------------
*/
Route::middleware(['tenant.context'])->get('/media/produtos/{product}/imagem', ProductImageController::class)
    ->name('produto.image');
Route::middleware(['tenant.context'])->get('/media/bebidas/{beverage}/imagem', BeverageImageController::class)
    ->name('bebida.image');

Route::get('/produto/{ref}', [ProductPublicController::class, 'show'])
    ->where('ref', '[A-Za-z0-9\-]+')
    ->name('produto.show');

/*
|--------------------------------------------------------------------------
| Carrinho (público)
|--------------------------------------------------------------------------
*/
Route::prefix('carrinho')->middleware('tenant.context')->group(function () {
    Route::get('/',                   [CartController::class, 'index'])->name('cart.index');
    Route::post('/adicionar/{produto}', [CartController::class, 'add'])->name('cart.add');
    Route::post('/adicionar-combo-promocao', [CartController::class, 'addPromotionCombo'])->name('cart.add-promotion-combo');
    Route::patch('/alterar/{produto}',  [CartController::class, 'update'])->name('cart.update');
    Route::delete('/remover/{produto}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/limpar',              [CartController::class, 'clear'])->name('cart.clear');
});

/*
|--------------------------------------------------------------------------
| Pizza Builder (público, com tenant context)
|--------------------------------------------------------------------------
*/
Route::get('/montar-pizza', [PizzaBuilderController::class, 'index'])
    ->middleware(['web', 'tenant.context'])
    ->name('pizza-builder.index');

Route::post('/montar-pizza/carrinho', [PizzaBuilderController::class, 'addToCart'])
    ->middleware(['web', 'tenant.context'])
    ->name('pizza-builder.cart.add');

/*
|--------------------------------------------------------------------------
| Checkout (cliente logado) e pagamento Pix
|--------------------------------------------------------------------------
*/
Route::middleware(['tenant.context'])->group(function () {
    Route::get('/checkout/dados', [GuestCheckoutController::class, 'create'])->name('checkout.customer.create');
    Route::post('/checkout/dados', [GuestCheckoutController::class, 'store'])->name('checkout.customer.store');
    Route::post('/checkout/combo/iniciar', [CheckoutController::class, 'startComboCheckout'])->name('checkout.combo-start');

    Route::middleware(['auth'])->group(function () {
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('/checkout/combo-direto', [CheckoutController::class, 'comboDirectCheckout'])->name('checkout.combo-direto');
    });

    Route::get('/pagamento/pix/{order}', [PaymentController::class, 'show'])->name('pix.show');
});

/*
|--------------------------------------------------------------------------
| Seleção de bebida (fluxo de compra individual)
|--------------------------------------------------------------------------
*/
Route::middleware(['tenant.context'])->group(function () {
    Route::get('/cardapio/bebidas/{produto}', [BeverageSelectionController::class, 'show'])
        ->name('bebidas.selecionar');
    Route::post('/cardapio/bebidas/finalizar/{produto}', [BeverageSelectionController::class, 'proceed'])
        ->name('bebidas.finalizar');
});

/*
|--------------------------------------------------------------------------
| Endereços (todos os perfis, apenas o dono edita/visualiza)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'tenant.context'])->group(function () {
    Route::resource('enderecos', AddressController::class)
        ->parameters(['enderecos' => 'endereco'])
        ->names('enderecos')
        ->except(['show']);
});

/*
|--------------------------------------------------------------------------
| Mercado Pago OAuth (gerenciamento de integração)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'role:adm|gerente|desenvolvedor'])->prefix('admin/mercado-pago')->as('admin.mercado-pago.')->group(function () {
    Route::get('/', [MercadoPagoOAuthController::class, 'index'])->name('index');
    Route::post('/reconcile', [MercadoPagoOAuthController::class, 'reconcilePayments'])
        ->middleware('role:desenvolvedor')
        ->name('reconcile');
    Route::post('/organizacao/politica-recebimento', [MercadoPagoOAuthController::class, 'updateReceivingMode'])->name('organization.receiving-mode');

    Route::get('/organizacao/autorizar', [MercadoPagoOAuthController::class, 'redirectOrganizationToOAuth'])->name('organization.authorize');
    Route::post('/organizacao/desconectar', [MercadoPagoOAuthController::class, 'disconnectOrganization'])->name('organization.disconnect');

    Route::get('/unidades/{unit}/autorizar', [MercadoPagoOAuthController::class, 'redirectToOAuth'])->name('authorize');
    Route::post('/unidades/{unit}/desconectar', [MercadoPagoOAuthController::class, 'disconnect'])->name('disconnect');

    Route::get('/{unit}/autorizar', [MercadoPagoOAuthController::class, 'redirectToOAuth']);
    Route::post('/{unit}/desconectar', [MercadoPagoOAuthController::class, 'disconnect']);
});

Route::get('/admin/mercado-pago/callback', [MercadoPagoOAuthController::class, 'callback'])
    ->name('admin.mercado-pago.callback');

// Aliases para compatibilidade com URLs antigas/alternativas registradas no Mercado Pago
Route::get('/oauth/mercado-pago/callback', [MercadoPagoOAuthController::class, 'callback']);
Route::get('/oauth/mercadopago/callback', [MercadoPagoOAuthController::class, 'callback']);
/*
|--------------------------------------------------------------------------
| Webhooks (públicos - sem autenticação)
|--------------------------------------------------------------------------
*/
Route::post('/webhooks/mercado-pago', [MercadoPagoWebhookController::class, 'handle'])
    ->name('webhooks.mercado-pago')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

Route::get('/webhooks/mercado-pago', [MercadoPagoWebhookController::class, 'status']);

Route::post('/api/webhooks/mercadopago', [MercadoPagoWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

Route::get('/api/webhooks/mercadopago', [MercadoPagoWebhookController::class, 'status']);

Route::post('/api/webhooks/mercado-pago', [MercadoPagoWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

Route::get('/api/webhooks/mercado-pago', [MercadoPagoWebhookController::class, 'status']);
