<?php
/*
--------------------------------------------------------------------------
| Checkout (cliente logado) e pagamento (PIX + Cartao)
--------------------------------------------------------------------------
*/

use App\Models\CatalogClass;
use App\Models\DailyPromotion;
use App\Services\CartService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
use App\Http\Controllers\Store\WelcomeController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;

// Controllers administrativos/gestão
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\BeverageBarcodeLookupController;
use App\Http\Controllers\Admin\CatalogStructureController;
use App\Http\Controllers\Admin\GlobalBeverageController;
use App\Http\Controllers\Admin\PromotionComboController;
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

// Landing page de marketing (home pública)
Route::get('/lp', fn() => view('lp'))->name('lp');

Route::get('/', function (Request $request) {
    $host = strtolower((string) $request->getHost());

    $normalizedHost = preg_replace('/^www\./', '', $host);

    $normalizedHost = is_string($normalizedHost)
        ? $normalizedHost
        : $host;

    /*
    |--------------------------------------------------------------------------
    | Domínio base do SaaS
    |--------------------------------------------------------------------------
    |
    | NÃO usar APP_URL aqui.
    | APP_URL pode mudar para app.ebdsystems.com.
    |
    */

    $baseDomain = env('BASE_DOMAIN', 'ebdsystems.com');

    /*
    |--------------------------------------------------------------------------
    | Subdomínios reservados do sistema
    |--------------------------------------------------------------------------
    |
    | Esses NÃO devem ser tratados como tenant.
    |
    */

    $reservedSubdomains = [
        'app',
        'admin',
        'notes',
        'www',
    ];

    /*
    |--------------------------------------------------------------------------
    | Extrai o subdomínio atual
    |--------------------------------------------------------------------------
    */

    $segments = explode('.', $normalizedHost);

    $subdomain = $segments[0] ?? null;

    /*
    |--------------------------------------------------------------------------
    | Verifica se é tenant válido
    |--------------------------------------------------------------------------
    */

    $isTenantSubdomain =
        $subdomain
        && ! in_array($subdomain, $reservedSubdomains, true)
        && $normalizedHost !== $baseDomain
        && str_ends_with($normalizedHost, '.' . $baseDomain);

    /*
    |--------------------------------------------------------------------------
    | Tenant → vitrine
    |--------------------------------------------------------------------------
    */

    if ($isTenantSubdomain) {
        return redirect()->route('vitrine');
    }

    /*
    |--------------------------------------------------------------------------
    | Sistema central
    |--------------------------------------------------------------------------
    */

    return view('welcome');
})->name('home')->middleware('web');

// Vitrine do cardápio (acesso direto)
Route::get('/welcome', function () {
    return redirect()->route('home');
})->name('welcome')->middleware('web');

// Vitrine para clientes após registro
Route::get('/vitrine', [WelcomeController::class, 'index'])
    ->name('vitrine')
    ->middleware(['web', 'tenant.context']);

Route::get('/vitrine/feed-sections', [WelcomeController::class, 'sections'])
    ->name('vitrine.sections')
    ->middleware(['web', 'tenant.context']);

Route::get('/vitrine/combos', [WelcomeController::class, 'combos'])
    ->name('vitrine.combos')
    ->middleware(['web', 'tenant.context']);

/*
|--------------------------------------------------------------------------
| Autenticação (Laravel Breeze)
|--------------------------------------------------------------------------
*/
require __DIR__ . '/auth.php';

/*
|--------------------------------------------------------------------------
| Dashboard (APENAS gerente/adm/producao)
| - Não usar Closure aqui. Sempre passar pelo controller para preencher os indicadores.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'tenant.context', 'role:adm|gerente|producao'])->group(function () {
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
        Route::post('/catalogo/estrutura/classes', [CatalogStructureController::class, 'storeClass'])
            ->name('catalogo.estrutura.classes.store');
        Route::patch('/catalogo/estrutura/classes/{id}/usage', [CatalogStructureController::class, 'updateClassUsage'])
            ->name('catalogo.estrutura.classes.usage');
        Route::delete('/catalogo/estrutura/classes/{id}', [CatalogStructureController::class, 'destroyClass'])
            ->name('catalogo.estrutura.classes.destroy');
        Route::post('/catalogo/estrutura/subclasses', [CatalogStructureController::class, 'storeSubclass'])
            ->name('catalogo.estrutura.subclasses.store');
        Route::delete('/catalogo/estrutura/subclasses/{id}', [CatalogStructureController::class, 'destroySubclass'])
            ->name('catalogo.estrutura.subclasses.destroy');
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
        Route::patch('/produtos/tamanhos-pizza', [PizzaSizeLibraryController::class, 'batchUpdate'])
            ->name('produtos.pizza-sizes.batch-update');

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

        Route::get('/catalogo/combos', [PromotionComboController::class, 'index'])
            ->name('combos.index');
        Route::get('/catalogo/combos/criar', [PromotionComboController::class, 'create'])
            ->name('combos.create');
        Route::post('/catalogo/combos', [PromotionComboController::class, 'store'])
            ->name('combos.store');
        Route::get('/catalogo/combos/{combo}/editar', [PromotionComboController::class, 'edit'])
            ->name('combos.edit');
        Route::put('/catalogo/combos/{combo}', [PromotionComboController::class, 'update'])
            ->name('combos.update');
        Route::delete('/catalogo/combos/{combo}', [PromotionComboController::class, 'destroy'])
            ->name('combos.destroy');

        Route::get('/configuracoes/entrega', [DeliverySettingsController::class, 'index'])
            ->name('entrega.index');
        Route::post('/configuracoes/entrega/endereco-loja', [DeliverySettingsController::class, 'upsertStoreAddress'])
            ->name('entrega.store-address.upsert');
        Route::post('/configuracoes/entrega/atendimento', [DeliverySettingsController::class, 'updateServiceHours'])
            ->name('entrega.service-hours.update');
        Route::patch('/configuracoes/entrega/atendimento/{day}', [DeliverySettingsController::class, 'updateServiceHourDay'])
            ->name('entrega.service-hours.update-day');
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

    Route::prefix('gerente')->as('gerente.')->middleware(['role:adm|gerente|desenvolvedor'])->group(function () {
        // Em vez de uma view própria, reaproveita o dashboard central
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Onboarding de slug (acessível a qualquer role gerencial, inclusive logo após registro)
        Route::get('/onboarding-slug',  [ManagerUnitController::class, 'onboardingSlug'])->name('onboarding-slug');
        Route::post('/onboarding-slug', [ManagerUnitController::class, 'storeOnboardingSlug'])->name('onboarding-slug.store');

        // Gestão de usuários (gerente e desenvolvedor)
        Route::middleware(['role:gerente|desenvolvedor'])->group(function () {
            Route::get('/usuarios',          [ManagerUserController::class, 'index'])->name('usuarios.index');
            Route::post('/usuarios',         [ManagerUserController::class, 'store'])->name('usuarios.store');
            Route::patch('/usuarios/{user}', [ManagerUserController::class, 'update'])->name('usuarios.update');
            Route::delete('/usuarios/{user}', [ManagerUserController::class, 'destroy'])->name('usuarios.destroy');
            Route::get('/filiais',                [ManagerUnitController::class, 'index'])->name('filiais.index');
            Route::post('/filiais',               [ManagerUnitController::class, 'store'])->name('filiais.store');
            Route::patch('/filiais/{unit}',       [ManagerUnitController::class, 'update'])->name('filiais.update');
            Route::delete('/filiais/{unit}',      [ManagerUnitController::class, 'destroy'])->name('filiais.destroy');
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
    Route::get('/',                      [CartController::class, 'index'])->name('cart.index');
    Route::post('/adicionar/{produto}',  [CartController::class, 'add'])->middleware('service_hours')->name('cart.add');
    Route::post('/adicionar-combo-promocao', [CartController::class, 'addPromotionCombo'])->middleware('service_hours')->name('cart.add-promotion-combo');
    Route::post('/adicionar-combo/{combo}',  [CartController::class, 'addCatalogCombo'])->middleware('service_hours')->name('cart.add-catalog-combo');
    Route::patch('/alterar/{produto}',   [CartController::class, 'update'])->name('cart.update');
    Route::delete('/remover/{produto}',  [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/limpar',               [CartController::class, 'clear'])->name('cart.clear');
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
    ->middleware(['web', 'tenant.context', 'service_hours'])
    ->name('pizza-builder.cart.add');

/*
|--------------------------------------------------------------------------
| Checkout (cliente logado) e pagamento Pix
|--------------------------------------------------------------------------
*/
Route::middleware(['tenant.context'])->group(function () {
    Route::get('/checkout/dados',  [GuestCheckoutController::class, 'create'])->name('checkout.customer.create');
    Route::post('/checkout/dados', [GuestCheckoutController::class, 'store'])->middleware('service_hours')->name('checkout.customer.store');
    Route::post('/checkout/combo/iniciar', [CheckoutController::class, 'startComboCheckout'])->middleware('service_hours')->name('checkout.combo-start');

    Route::middleware(['auth'])->group(function () {
        Route::post('/checkout',             [CheckoutController::class, 'store'])->middleware('service_hours')->name('checkout.store');
        Route::post('/checkout/combo-direto', [CheckoutController::class, 'comboDirectCheckout'])->middleware('service_hours')->name('checkout.combo-direto');
    });

    Route::get('/pagamento/checkout/{order}', [PaymentController::class, 'checkout'])->name('payment.checkout');
    Route::get('/pagamento/checkout/{order}/cartao', [PaymentController::class, 'checkoutCard'])->name('payment.checkout.card');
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
