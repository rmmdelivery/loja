<?php

namespace App\Services;

use App\Models\Beverage;
use App\Models\CatalogClass;
use App\Models\DailyPromotion;
use App\Models\PromotionCombo;
use App\Models\Product;
use App\Models\ProductAdditional;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Cache;

class WelcomePageService
{
    public const INITIAL_SECTION_LIMIT = 4;

    public const SECTION_BATCH_SIZE = 4;

    public const COMBO_BATCH_SIZE = 4;

    public function getViewData(TenantContext $tenantContext, CartService $cartService): array
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $welcomeCart = $cartService->getCart();

        if ($organizationId <= 0 || $unitId <= 0) {
            return [
                'categorias' => [],
                'feedSections' => [],
                'productAdditionalsByClass' => [],
                'promotion' => null,
                'promoProduct' => null,
                'promoBeverage' => null,
                'promoProductPriceSlug' => null,
                'combosUrl' => null,
                'nextCombosOffset' => 0,
                'hasMoreCombos' => false,
                'comboBatchSize' => self::COMBO_BATCH_SIZE,
                'welcomeCart' => $welcomeCart,
                'hasBeverages' => false,
                'showPizzaBuilder' => false,
                'sectionsUrl' => null,
                'nextSectionsOffset' => 0,
                'hasMoreSections' => false,
                'sectionBatchSize' => self::SECTION_BATCH_SIZE,
            ];
        }

        $payload = $this->getTenantPayload($organizationId, $unitId);
        $initialSections = array_slice($payload['feedSections'], 0, self::INITIAL_SECTION_LIMIT);

        return [
            'categorias' => $payload['categories'],
            'feedSections' => $initialSections,
            'productAdditionalsByClass' => $payload['productAdditionalsByClass'],
            'promotion' => $payload['promotion'],
            'promoProduct' => $payload['promoProduct'],
            'promoBeverage' => $payload['promoBeverage'],
            'promoProductPriceSlug' => $payload['promoProductPriceSlug'],
            'combosUrl' => route('vitrine.combos', absolute: false),
            'nextCombosOffset' => 0,
            'hasMoreCombos' => count($payload['promotionCombos']) > 0,
            'comboBatchSize' => self::COMBO_BATCH_SIZE,
            'welcomeCart' => $welcomeCart,
            'hasBeverages' => $payload['hasBeverages'],
            'showPizzaBuilder' => $payload['showPizzaBuilder'],
            'sectionsUrl' => route('vitrine.sections', absolute: false),
            'nextSectionsOffset' => count($initialSections),
            'hasMoreSections' => count($payload['feedSections']) > count($initialSections),
            'sectionBatchSize' => self::SECTION_BATCH_SIZE,
        ];
    }

    public function getDeferredSectionsData(TenantContext $tenantContext, int $offset, int $limit): array
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        if ($organizationId <= 0 || $unitId <= 0) {
            return [
                'html' => '',
                'nextOffset' => 0,
                'hasMore' => false,
            ];
        }

        $payload = $this->getTenantPayload($organizationId, $unitId);
        $feedSections = $payload['feedSections'];
        $slice = array_slice($feedSections, $offset, $limit);

        return [
            'html' => view('partials.welcome-feed-sections', [
                'feedSections' => $slice,
                'productAdditionalsByClass' => $payload['productAdditionalsByClass'],
            ])->render(),
            'nextOffset' => $offset + count($slice),
            'hasMore' => ($offset + count($slice)) < count($feedSections),
        ];
    }

    public function getDeferredCombosData(TenantContext $tenantContext, int $offset, int $limit): array
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        if ($organizationId <= 0 || $unitId <= 0) {
            return [
                'html' => '',
                'nextOffset' => 0,
                'hasMore' => false,
            ];
        }

        $payload = $this->getTenantPayload($organizationId, $unitId);
        $combos = $payload['promotionCombos'];
        $slice = array_slice($combos, $offset, $limit);

        return [
            'html' => view('partials.welcome-combos', [
                'combos' => $slice,
            ])->render(),
            'nextOffset' => $offset + count($slice),
            'hasMore' => ($offset + count($slice)) < count($combos),
        ];
    }

    private function getTenantPayload(int $organizationId, int $unitId): array
    {
        return Cache::remember(
            $this->cacheKey($organizationId, $unitId),
            now()->addMinutes(2),
            fn(): array => $this->buildTenantPayload($organizationId, $unitId)
        );
    }

    private function buildTenantPayload(int $organizationId, int $unitId): array
    {
        $hasVisibleProductPrice = static function (Product $product): bool {
            if ($product->sizes->isNotEmpty()) {
                return $product->sizes->contains(static fn($size): bool => (float) $size->price > 0);
            }

            return (float) $product->price > 0;
        };

        $products = Product::query()
            ->tenant($organizationId, $unitId)
            ->where('active', true)
            ->with([
                'sizes' => fn($query) => $query
                    ->where('active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->latest()
            ->take(10000)
            ->get()
            ->filter($hasVisibleProductPrice)
            ->values();

        $beverages = Beverage::query()
            ->where('active', true)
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

        $categories = CatalogClass::query()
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
                    ->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $feedSections = $categories->flatMap(function ($category) use ($products, $productAdditionalsByClass) {
            $productsByClass = $products
                ->where('catalog_class_id', $category->id)
                ->values();

            if ($productsByClass->isEmpty()) {
                return collect();
            }

            $knownSubclassIds = $category->subclasses
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->all();

            $sections = $category->subclasses
                ->map(function ($subclass) use ($productsByClass, $category, $productAdditionalsByClass) {
                    $items = $productsByClass
                        ->where('catalog_subclass_id', $subclass->id)
                        ->values();

                    if ($items->isEmpty()) {
                        return null;
                    }

                    return [
                        'category_id' => (string) $category->id,
                        'category_name' => $category->name,
                        'category_slug' => $category->slug,
                        'subclass_name' => $subclass->name,
                        'kind' => 'product',
                        'items' => $items
                            ->map(fn(Product $product): array => $this->mapProductItem($product, $productAdditionalsByClass))
                            ->values()
                            ->all(),
                    ];
                })
                ->filter();

            $otherItems = $productsByClass
                ->filter(fn($product) => ! in_array((int) ($product->catalog_subclass_id ?? 0), $knownSubclassIds, true))
                ->values();

            if ($otherItems->isNotEmpty()) {
                $sections->push([
                    'category_id' => (string) $category->id,
                    'category_name' => $category->name,
                    'category_slug' => $category->slug,
                    'subclass_name' => 'Outros',
                    'kind' => 'product',
                    'items' => $otherItems
                        ->map(fn(Product $product): array => $this->mapProductItem($product, $productAdditionalsByClass))
                        ->values()
                        ->all(),
                ]);
            }

            return $sections->values();
        })->values();

        $uncategorizedProducts = $products
            ->whereNull('catalog_class_id')
            ->values();

        if ($uncategorizedProducts->isNotEmpty()) {
            $feedSections->prepend([
                'category_id' => 'sem-categoria',
                'category_name' => 'Destaques',
                'category_slug' => null,
                'subclass_name' => 'Produtos',
                'kind' => 'product',
                'items' => $uncategorizedProducts
                    ->map(fn(Product $product): array => $this->mapProductItem($product, $productAdditionalsByClass))
                    ->values()
                    ->all(),
            ]);
        }

        if ($beverages->isNotEmpty()) {
            $feedSections->push([
                'category_id' => 'bebidas',
                'category_name' => 'Bebidas',
                'category_slug' => 'bebidas',
                'subclass_name' => 'Bebidas',
                'kind' => 'beverage',
                'items' => $beverages
                    ->map(fn(Beverage $beverage): array => $this->mapBeverageItem($beverage))
                    ->values()
                    ->all(),
            ]);
        }

        $promotion = DailyPromotion::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->forCurrentPeriod()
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

        $promoProductModel = $promotion?->products?->first();
        $promoBeverageModel = $promotion?->beverages?->first();
        $promoProductPriceSlug = null;

        $promotionCombos = PromotionCombo::query()
            ->tenant($organizationId, $unitId)
            ->activeWindow()
            ->with([
                'items.product' => fn($query) => $query
                    ->tenant($organizationId, $unitId)
                    ->where('active', true)
                    ->with([
                        'sizes' => fn($sizeQuery) => $sizeQuery
                            ->where('active', true)
                            ->orderBy('sort_order')
                            ->orderBy('id'),
                    ]),
                'items.beverage' => fn($query) => $query
                    ->tenant($organizationId, $unitId)
                    ->where('active', true),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn(PromotionCombo $combo): array => $this->mapPromotionCombo($combo))
            ->filter(fn(array $combo): bool => ! empty($combo['items']))
            ->values()
            ->all();

        if ($promotion?->combo_compare_price !== null && $promoProductModel && $promoBeverageModel) {
            $targetProductPrice = (float) $promotion->combo_compare_price - (float) $promoBeverageModel->price;
            $matchedSize = $promoProductModel->sizes
                ->first(static fn($size) => abs((float) $size->price - $targetProductPrice) < 0.01);
            $promoProductPriceSlug = $matchedSize?->slug;
        }

        return [
            'categories' => $categories
                ->map(fn($category): array => [
                    'id' => (int) $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                ])
                ->values()
                ->all(),
            'feedSections' => $feedSections->values()->all(),
            'productAdditionalsByClass' => $productAdditionalsByClass,
            'promotion' => $promotion ? [
                'id' => (int) $promotion->id,
                'description' => $promotion->description,
                'combo_price' => $promotion->combo_price !== null ? (float) $promotion->combo_price : null,
                'combo_compare_price' => $promotion->combo_compare_price !== null ? (float) $promotion->combo_compare_price : null,
            ] : null,
            'promoProduct' => $promoProductModel ? $this->mapPromoProduct($promoProductModel) : null,
            'promoBeverage' => $promoBeverageModel ? $this->mapPromoBeverage($promoBeverageModel) : null,
            'promoProductPriceSlug' => $promoProductPriceSlug,
            'promotionCombos' => $promotionCombos,
            'hasBeverages' => $beverages->isNotEmpty(),
            'showPizzaBuilder' => $categories->contains(static fn($category): bool => (string) $category->slug === 'pizzas'),
        ];
    }

    private function mapPromotionCombo(PromotionCombo $combo): array
    {
        $mappedItems = $combo->items
            ->map(function ($item): ?array {
                if ($item->item_type === 'product' && $item->product) {
                    $productName = (string) $item->product->name;
                    $sizeLabel = '';
                    $extraUnitPrice = (float) $item->product->price;
                    $fallbackSize = $item->product->sizes
                        ->filter(static fn($size): bool => (float) $size->price > 0)
                        ->sortBy(static fn($size): float => (float) $size->price)
                        ->first();

                    if ($fallbackSize && (float) $fallbackSize->price > 0) {
                        $extraUnitPrice = (float) $fallbackSize->price;
                    }

                    if (filled($item->product_price_slug)) {
                        $size = $item->product->sizes->firstWhere('slug', (string) $item->product_price_slug);
                        $sizeLabel = (string) ($size?->name ?: $item->product_price_slug);
                        if ($size && (float) $size->price > 0) {
                            $extraUnitPrice = (float) $size->price;
                        }
                    }

                    return [
                        'combo_item_id' => (int) $item->id,
                        'type' => 'product',
                        'included_quantity' => max(1, (int) $item->quantity),
                        'quantity' => max(1, (int) $item->quantity),
                        'product_id' => (int) $item->product->id,
                        'product_price_slug' => $item->product_price_slug ? (string) $item->product_price_slug : null,
                        'extra_unit_price' => round(max(0, $extraUnitPrice), 2),
                        'name' => $sizeLabel !== '' ? sprintf('%s (%s)', $productName, $sizeLabel) : $productName,
                        'image_url' => $item->product->cover_url,
                    ];
                }

                if ($item->item_type === 'beverage' && $item->beverage) {
                    $volumeLabel = trim((string) ($item->beverage->volume_label ?: ($item->beverage->volume_ml ? $item->beverage->volume_ml . 'ml' : '')));
                    $displayName = trim((string) $item->beverage->name . ($volumeLabel !== '' ? ' ' . $volumeLabel : ''));
                    $name = trim((string) $item->beverage->brand . ' ' . (string) $item->beverage->name);

                    return [
                        'combo_item_id' => (int) $item->id,
                        'type' => 'beverage',
                        'included_quantity' => max(1, (int) $item->quantity),
                        'quantity' => max(1, (int) $item->quantity),
                        'beverage_id' => (int) $item->beverage->id,
                        'extra_unit_price' => round(max(0, (float) $item->beverage->price), 2),
                        'name' => $name,
                        'display_name' => $displayName,
                        'volume_label' => $volumeLabel !== '' ? $volumeLabel : null,
                        'image_url' => $item->beverage->cover_url,
                    ];
                }

                return null;
            })
            ->filter()
            ->values();

        $summary = $mappedItems
            ->take(3)
            ->map(static fn(array $item): string => sprintf('%dx %s', (int) $item['quantity'], (string) $item['name']))
            ->implode(' + ');

        $mainImage = (string) ($mappedItems->first()['image_url'] ?? asset('images/todos.png'));
        $thumbnails = $mappedItems
            ->take(4)
            ->map(static fn(array $item): array => [
                'name' => (string) $item['name'],
                'image_url' => (string) $item['image_url'],
            ])
            ->values()
            ->all();

        return [
            'id' => (int) $combo->id,
            'name' => (string) $combo->name,
            'description' => (string) ($combo->description ?? ''),
            'combo_price' => (float) $combo->combo_price,
            'combo_compare_price' => $combo->combo_compare_price !== null ? (float) $combo->combo_compare_price : null,
            'summary' => $summary,
            'items' => $mappedItems->all(),
            'main_image_url' => $mainImage,
            'thumbnails' => $thumbnails,
        ];
    }

    private function mapProductItem(Product $product, array $productAdditionalsByClass): array
    {
        $sizeOptions = $product->sizes
            ->filter(static fn($size): bool => (float) $size->price > 0)
            ->map(static fn($size): array => [
                'id' => (int) $size->id,
                'name' => (string) $size->name,
                'sliceCount' => $size->slice_count !== null ? (int) $size->slice_count : null,
                'diameterCm' => $size->diameter_cm !== null ? (float) $size->diameter_cm : null,
                'flavorsAllowed' => $size->flavors_allowed !== null ? (int) $size->flavors_allowed : null,
                'price' => (float) $size->price,
            ])
            ->values()
            ->all();

        $defaultDisplayPrice = count($sizeOptions) > 0
            ? (float) collect($sizeOptions)->min('price')
            : (float) $product->price;

        return [
            'id' => (int) $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => (float) $product->price,
            'catalog_class_id' => $product->catalog_class_id !== null ? (int) $product->catalog_class_id : null,
            'catalog_subclass_id' => $product->catalog_subclass_id !== null ? (int) $product->catalog_subclass_id : null,
            'cover_url' => $product->cover_url,
            'cover_srcset' => $product->cover_srcset,
            'size_options' => $sizeOptions,
            'default_display_price' => $defaultDisplayPrice,
            'is_visible_on_welcome' => $defaultDisplayPrice > 0,
            'additionals' => $productAdditionalsByClass[(string) $product->catalog_class_id][(string) ($product->catalog_subclass_id ?? 0)]
                ?? $productAdditionalsByClass[(string) $product->catalog_class_id]['0']
                ?? [],
        ];
    }

    private function mapBeverageItem(Beverage $beverage): array
    {
        return [
            'id' => (int) $beverage->id,
            'name' => $beverage->name,
            'brand' => $beverage->brand,
            'volume_ml' => $beverage->volume_ml !== null ? (int) $beverage->volume_ml : null,
            'volume_label' => $beverage->volume_label,
            'package_type' => $beverage->package_type,
            'description' => $beverage->description,
            'price' => (float) $beverage->price,
            'cover_url' => $beverage->cover_url,
            'cover_srcset' => $beverage->cover_srcset,
        ];
    }

    private function mapPromoProduct(Product $product): array
    {
        return [
            'id' => (int) $product->id,
            'name' => $product->name,
            'cover_url' => $product->cover_url,
            'cover_srcset' => $product->cover_srcset,
            'sizes' => $product->sizes
                ->map(static fn($size): array => [
                    'slug' => $size->slug,
                    'price' => (float) $size->price,
                ])
                ->values()
                ->all(),
        ];
    }

    private function mapPromoBeverage(Beverage $beverage): array
    {
        return [
            'id' => (int) $beverage->id,
            'name' => $beverage->name,
            'volume_ml' => $beverage->volume_ml !== null ? (int) $beverage->volume_ml : null,
            'volume_label' => $beverage->volume_label,
            'price' => (float) $beverage->price,
            'cover_url' => $beverage->cover_url,
            'cover_srcset' => $beverage->cover_srcset,
        ];
    }

    private function cacheKey(int $organizationId, int $unitId): string
    {
        return sprintf('welcome:tenant:%d:%d:v2', $organizationId, $unitId);
    }

    public function forgetTenantCache(int $organizationId, int $unitId): void
    {
        Cache::forget($this->cacheKey($organizationId, $unitId));
    }
}
