<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddCartItemRequest;
use App\Http\Requests\Store\UpdateCartItemRequest;
use App\Models\DailyPromotion;
use App\Models\ProductAdditional;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Beverage;
use App\Models\PromotionCombo;
use App\Models\PromotionComboItem;
use App\Models\Unit;
use App\Services\CartService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use NumberFormatter;
use Symfony\Component\HttpFoundation\Response;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function index(TenantContext $tenantContext)
    {
        $cart = $this->cartService->getCart();
        $homeUrl = $this->resolveTenantHomeUrl($tenantContext) ?? url('/');

        return view('cart.index', compact('cart', 'homeUrl'));
    }

    public function add(AddCartItemRequest $request, string $produto, TenantContext $tenantContext)
    {
        $itemKind = (string) $request->validated('item_kind', '');
        $item = match ($itemKind) {
            'product' => Product::tenant($tenantContext->organizationId(), $tenantContext->unitId())->find($produto),
            'beverage' => Beverage::tenant($tenantContext->organizationId(), $tenantContext->unitId())->find($produto),
            default => Product::tenant($tenantContext->organizationId(), $tenantContext->unitId())->find($produto)
                ?? Beverage::tenant($tenantContext->organizationId(), $tenantContext->unitId())->find($produto),
        };

        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }

        if ($item instanceof Product && $request->filled('selected_size_id')) {
            $selection = $this->resolveConfiguredProductSelection(
                $item,
                (int) $request->validated('selected_size_id'),
                (string) $request->validated('selected_additional_id', 'none')
            );

            $result = $this->cartService->addConfiguredProduct($item, $selection, (int) $request->validated('qty', 1));

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'lineKey' => $result['lineKey'],
                    'cart' => $result['cart'],
                ]);
            }

            return redirect()->route('cart.index')->with('status', 'Produto configurado adicionado ao carrinho.');
        }

        $cart = $this->cartService->add($item, (int) $request->validated('qty', 1));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'lineKey' => $this->cartService->lineKeyFor($item),
                'cart' => $cart,
            ]);
        }

        $itemType = $item instanceof Beverage ? 'Bebida' : 'Produto';
        return redirect()->route('cart.index')->with('status', $itemType . ' adicionado ao carrinho.');
    }

    public function addPromotionCombo(AddCartItemRequest $request, TenantContext $tenantContext)
    {
        $promotion = DailyPromotion::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->where('active', true)
            ->forCurrentPeriod()
            ->with([
                'products' => fn($q) => $q
                    ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                    ->wherePivot('organization_id', $tenantContext->organizationId())
                    ->wherePivot('unit_id', $tenantContext->unitId())
                    ->where('active', true),
                'beverages' => fn($q) => $q
                    ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                    ->wherePivot('organization_id', $tenantContext->organizationId())
                    ->wherePivot('unit_id', $tenantContext->unitId())
                    ->where('active', true),
            ])
            ->first();

        if (! $promotion || ! $promotion->combo_price) {
            return redirect()->route('home')->with('status', 'Combo indisponivel no momento.');
        }

        $product = $promotion->products->first();
        $beverage = $promotion->beverages->first();

        if (! $product || ! $beverage) {
            return redirect()->route('home')->with('status', 'Configure produto e bebida na promocao do dia.');
        }

        $comboName = sprintf(
            'Combo do Dia: %s + %s',
            $product->name,
            $this->formatPromotionComboBeverageLabel($beverage)
        );
        $comboImage = $product->cover_url;
        $comboSizeLabel = $this->resolvePromotionComboSizeLabel($promotion, $product, $beverage);

        $cart = $this->cartService->addPromotionCombo(
            (int) $promotion->id,
            $comboName,
            (float) $promotion->combo_price,
            $comboImage,
            (int) $request->validated('qty', 1),
            (int) $product->id,
            $comboSizeLabel
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'cart' => $cart,
            ]);
        }

        return redirect()->route('cart.index')->with('status', 'Combo promocional adicionado ao carrinho.');
    }

    public function addCatalogCombo(AddCartItemRequest $request, PromotionCombo $combo, TenantContext $tenantContext)
    {
        abort_unless(
            $combo->organization_id === $tenantContext->organizationId()
                && $combo->unit_id === $tenantContext->unitId(),
            404
        );

        $combo->load([
            'items.product' => fn($query) => $query
                ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                ->where('active', true)
                ->with([
                    'sizes' => fn($sizeQuery) => $sizeQuery
                        ->where('active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id'),
                ]),
            'items.beverage' => fn($query) => $query
                ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                ->where('active', true),
        ]);

        $requestedItems = collect((array) $request->validated('combo_item_quantities', []))
            ->mapWithKeys(static function (array $row): array {
                return [
                    (int) ($row['combo_item_id'] ?? 0) => (int) ($row['quantity'] ?? 0),
                ];
            });

        $mainImage = null;
        $summaryParts = [];
        $extraSummaryParts = [];
        $extraTotal = 0.0;
        $lineSignatureParts = [];
        $hasCustomization = false;

        foreach ($combo->items as $item) {
            $includedQty = max(1, (int) $item->quantity);
            $selectedQty = (int) ($requestedItems->get((int) $item->id, $includedQty));
            $selectedQty = max($includedQty, $selectedQty);
            $extraQty = max(0, $selectedQty - $includedQty);

            $lineSignatureParts[] = sprintf('%d:%d', (int) $item->id, $selectedQty);
            $hasCustomization = $hasCustomization || $selectedQty !== $includedQty;

            if ($item->item_type === 'product' && $item->product) {
                $mainImage ??= $item->product->cover_url;

                $productName = (string) $item->product->name;
                $summaryParts[] = sprintf('%dx %s', $selectedQty, $productName);

                if ($extraQty > 0) {
                    $extraUnitPrice = $this->resolveCatalogComboProductUnitPrice($item);
                    $itemExtraTotal = round($extraUnitPrice * $extraQty, 2);
                    $extraTotal += $itemExtraTotal;

                    $extraSummaryParts[] = sprintf(
                        '+%dx %s (R$ %s)',
                        $extraQty,
                        $productName,
                        number_format($itemExtraTotal, 2, ',', '.')
                    );
                }

                continue;
            }

            if ($item->item_type === 'beverage' && $item->beverage) {
                $beverageName = trim($item->beverage->brand . ' ' . $item->beverage->name);
                $mainImage ??= $item->beverage->cover_url;
                $summaryParts[] = sprintf('%dx %s', $selectedQty, $beverageName);

                if ($extraQty > 0) {
                    $extraUnitPrice = max(0, (float) $item->beverage->price);
                    $itemExtraTotal = round($extraUnitPrice * $extraQty, 2);
                    $extraTotal += $itemExtraTotal;

                    $extraSummaryParts[] = sprintf(
                        '+%dx %s (R$ %s)',
                        $extraQty,
                        $beverageName,
                        number_format($itemExtraTotal, 2, ',', '.')
                    );
                }
            }
        }

        if ($summaryParts === []) {
            return redirect()->route('home')->with('status', 'Combo indisponivel no momento.');
        }

        $summary = implode(' + ', array_slice($summaryParts, 0, 3));

        if ($extraSummaryParts !== []) {
            $summary = trim($summary . ' | Extras: ' . implode(', ', $extraSummaryParts));
        }

        $lineSuffix = $hasCustomization
            ? substr(sha1(implode('|', $lineSignatureParts)), 0, 10)
            : null;

        $cart = $this->cartService->addCatalogCombo(
            (int) $combo->id,
            (string) $combo->name,
            (float) $combo->combo_price,
            $mainImage,
            $summary,
            (int) $request->validated('qty', 1),
            round($extraTotal, 2),
            $lineSuffix
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'cart' => $cart,
            ]);
        }

        return redirect()->route('cart.index')->with('status', 'Combo adicionado ao carrinho.');
    }

    private function resolveCatalogComboProductUnitPrice(PromotionComboItem $item): float
    {
        if ($item->item_type !== 'product' || ! $item->product) {
            return 0.0;
        }

        $fallback = max(0, (float) $item->product->price);
        $fallbackSize = $item->product->sizes
            ->filter(static fn($size): bool => (float) $size->price > 0)
            ->sortBy(static fn($size): float => (float) $size->price)
            ->first();

        if ($fallbackSize) {
            $fallback = (float) $fallbackSize->price;
        }

        if (! filled($item->product_price_slug)) {
            return $fallback;
        }

        $size = $item->product->sizes->firstWhere('slug', (string) $item->product_price_slug);

        if (! $size) {
            return $fallback;
        }

        return max(0, (float) $size->price);
    }

    private function normalizePromotionComboBeverageName(string $brand, string $name): string
    {
        $brand = trim($brand);
        $name = trim($name);

        if ($brand === '' || $name === '') {
            return $name;
        }

        $pattern = '/^' . preg_quote($brand, '/') . '[\s\-:]+/iu';
        $normalizedName = preg_replace($pattern, '', $name);
        $normalizedName = is_string($normalizedName) ? trim($normalizedName) : $name;

        return $normalizedName !== '' ? $normalizedName : $name;
    }

    private function formatPromotionComboBeverageLabel(Beverage $beverage): string
    {
        $name = $this->normalizePromotionComboBeverageName((string) $beverage->brand, (string) $beverage->name);
        $packageType = $this->formatPromotionComboPackageType((string) $beverage->package_type);
        $volume = $this->formatPromotionComboVolume((int) ($beverage->volume_ml ?? 0));

        return trim(implode(' ', array_filter([$name, $packageType, $volume])));
    }

    private function formatPromotionComboPackageType(string $packageType): string
    {
        return match (trim($packageType)) {
            'lata' => 'Lata',
            'garrafa' => 'Garrafa',
            'long_neck' => 'Long neck',
            'pet' => 'Garrafa PET',
            default => '',
        };
    }

    private function formatPromotionComboVolume(int $volumeMl): string
    {
        if ($volumeMl <= 0) {
            return '';
        }

        if ($volumeMl >= 1000) {
            $liters = $volumeMl / 1000;
            $formatted = class_exists(NumberFormatter::class)
                ? NumberFormatter::create('pt_BR', NumberFormatter::DECIMAL)
                : null;

            if ($formatted) {
                $formatted->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 0);
                $formatted->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 2);

                return trim($formatted->format($liters) . ' L');
            }

            return rtrim(rtrim(number_format($liters, 2, '.', ''), '0'), '.') . ' L';
        }

        return $volumeMl . ' ml';
    }

    public function update(UpdateCartItemRequest $request, string $produto, TenantContext $tenantContext)
    {
        if ($this->isCartLineKey($produto)) {
            $cart = $this->cartService->updateByKey($produto, (int) $request->validated('qty'));

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'cart' => $cart,
                ]);
            }

            if ($this->isCartEmpty($cart)) {
                return $this->redirectToTenantHome($tenantContext);
            }

            return back();
        }

        // Tenta carregar como Product primeiro, depois como Beverage
        $item = Product::tenant($tenantContext->organizationId(), $tenantContext->unitId())->find($produto)
            ?? Beverage::tenant($tenantContext->organizationId(), $tenantContext->unitId())->find($produto);

        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }

        $cart = $this->cartService->update($item, (int) $request->validated('qty'));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'cart' => $cart,
            ]);
        }

        if ($this->isCartEmpty($cart)) {
            return $this->redirectToTenantHome($tenantContext);
        }

        return back();
    }

    public function remove(string $produto, TenantContext $tenantContext): Response|JsonResponse|RedirectResponse
    {
        if ($this->isCartLineKey($produto)) {
            $this->cartService->removeByKey($produto);
            $cart = $this->cartService->getCart();

            if (request()->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'cart' => $cart,
                ]);
            }

            if ($this->isCartEmpty($cart)) {
                return $this->redirectToTenantHome($tenantContext);
            }

            return back();
        }

        // Tenta carregar como Product primeiro, depois como Beverage
        $item = Product::tenant($tenantContext->organizationId(), $tenantContext->unitId())->find($produto)
            ?? Beverage::tenant($tenantContext->organizationId(), $tenantContext->unitId())->find($produto);

        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }

        $this->cartService->remove($item);
        $cart = $this->cartService->getCart();

        if (request()->expectsJson()) {
            return response()->json([
                'ok' => true,
                'cart' => $cart,
            ]);
        }

        if ($this->isCartEmpty($cart)) {
            return $this->redirectToTenantHome($tenantContext);
        }

        return back();
    }

    public function clear(TenantContext $tenantContext)
    {
        $this->cartService->clear();

        return $this->redirectToTenantHome($tenantContext);
    }

    private function redirectToTenantHome(TenantContext $tenantContext): RedirectResponse
    {
        $canonicalUrl = $this->resolveTenantHomeUrl($tenantContext);

        if (is_string($canonicalUrl) && $canonicalUrl !== '') {
            return redirect()->away($canonicalUrl);
        }

        return redirect()->route('home');
    }

    private function resolveTenantHomeUrl(TenantContext $tenantContext): ?string
    {
        if (! $tenantContext->isResolved()) {
            return null;
        }

        $unitSlug = (string) Unit::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->whereKey($tenantContext->unitId())
            ->value('slug');

        if ($unitSlug === '') {
            return null;
        }

        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystems.com')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');
        $port = $isProduction
            ? config('tenancy.ports.production')
            : config('tenancy.ports.development');
        $portSuffix = ! empty($port) ? ":{$port}" : '';
        return "{$scheme}://{$unitSlug}.{$baseDomain}{$portSuffix}";
    }

    private function isCartLineKey(string $produto): bool
    {
        return str_starts_with($produto, 'combo-')
            || str_starts_with($produto, 'configured-')
            || str_starts_with($produto, 'product-')
            || str_starts_with($produto, 'beverage-')
            || str_starts_with($produto, 'pizza-builder-');
    }

    /**
     * @param array{items?: array<int|string, mixed>, count?: int} $cart
     */
    private function isCartEmpty(array $cart): bool
    {
        $count = (int) ($cart['count'] ?? 0);
        if ($count <= 0) {
            return true;
        }

        $items = $cart['items'] ?? [];

        return ! is_array($items) || $items === [];
    }

    /**
     * @return array{size_id:int,size_name:string,size_price:float,additional_id:?string,additional_name:?string,additional_price:float}
     */
    private function resolveConfiguredProductSelection(Product $product, int $selectedSizeId, string $selectedAdditionalId): array
    {
        $size = $product->sizes()
            ->where('active', true)
            ->whereKey($selectedSizeId)
            ->first();

        abort_if($size === null, 422, 'Tamanho do produto invalido.');

        $normalizedAdditionalId = trim($selectedAdditionalId);
        if ($normalizedAdditionalId === '' || $normalizedAdditionalId === 'none') {
            return [
                'size_id' => (int) $size->id,
                'size_name' => $this->formatProductSizeLabel($size),
                'size_price' => (float) $size->price,
                'additional_id' => 'none',
                'additional_name' => 'Sem adicional',
                'additional_price' => 0.0,
            ];
        }

        $additional = ProductAdditional::query()
            ->where('active', true)
            ->where('organization_id', $product->organization_id)
            ->where('unit_id', $product->unit_id)
            ->where('catalog_class_id', $product->catalog_class_id)
            ->where(function ($query) use ($product): void {
                if ($product->catalog_subclass_id !== null) {
                    $query->where('catalog_subclass_id', $product->catalog_subclass_id)
                        ->orWhereNull('catalog_subclass_id');

                    return;
                }

                $query->whereNull('catalog_subclass_id');
            })
            ->whereKey((int) $normalizedAdditionalId)
            ->first();

        abort_if($additional === null, 422, 'Adicional do produto invalido.');

        return [
            'size_id' => (int) $size->id,
            'size_name' => $this->formatProductSizeLabel($size),
            'size_price' => (float) $size->price,
            'additional_id' => (string) $additional->id,
            'additional_name' => $additional->name,
            'additional_price' => (float) $additional->price,
        ];
    }

    private function formatProductSizeLabel(ProductSize $size): string
    {
        $parts = [];

        if ($size->slice_count !== null) {
            $parts[] = $size->slice_count . ' fatias';
        }

        if ($size->diameter_cm !== null) {
            $parts[] = rtrim(rtrim(number_format((float) $size->diameter_cm, 2, '.', ''), '0'), '.') . ' cm';
        }

        if ($size->flavors_allowed !== null) {
            $parts[] = $size->flavors_allowed . ' sabores';
        }

        return count($parts) === 0 ? (string) $size->name : $size->name . ' • ' . implode(' • ', $parts);
    }

    private function resolvePromotionComboSizeLabel(DailyPromotion $promotion, Product $product, Beverage $beverage): ?string
    {
        $sizes = $product->sizes()
            ->where('active', true)
            ->orderByDesc('price')
            ->get();

        if ($sizes->isEmpty()) {
            return null;
        }

        $referenceProductPrice = round((float) $promotion->combo_compare_price - (float) $beverage->price, 2);

        $selectedSize = $sizes->first(static function (ProductSize $size) use ($referenceProductPrice): bool {
            return round((float) $size->price, 2) === $referenceProductPrice;
        });

        $selectedSize ??= $sizes->first();

        return $selectedSize ? $this->formatProductSizeLabel($selectedSize) : null;
    }
}
