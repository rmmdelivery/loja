<?php

namespace App\Services;

use App\Domain\PizzaBuilder\PizzaBuilderDomain;
use App\Models\CatalogClass;
use App\Models\PizzaSizeTemplate;
use App\Models\Product;
use App\Models\ProductAdditional;
use App\Support\Tenancy\TenantContext;

final class PizzaBuilderService
{
    public function __construct(
        private readonly PizzaBuilderDomain $domain,
        private readonly CartService $cartService,
    ) {}

    /**
     * Retorna templates ativos e sabores disponíveis (classe pizza) para o tenant.
     *
     * @return array{
     *   templates: array<int, array{id:int,name:string,flavor_count:int,slice_count:int,diameter_cm:float}>,
     *   products: array<int, array{id:int,name:string,image:?string,basePrice:float,pricesByFlavors:array<int,float>}>,
     *   pizzaClassId: ?int,
     *   additionals: array<int, array{id:int,name:string,price:float}>,
     *   progressImages: array{plate:string,half:string,oneThird:string,twoThirds:string,full:string}
     * }
     */
    public function getBuilderData(TenantContext $tc): array
    {
        $orgId  = $tc->organizationId();
        $unitId = $tc->unitId();

        $pizzaClass = CatalogClass::query()
            ->tenant($orgId, $unitId)
            ->where('active', true)
            ->where(function ($query): void {
                $query->where('slug', 'pizza')
                    ->orWhere('slug', 'pizzas')
                    ->orWhere('name', 'like', '%pizza%');
            })
            ->first(['id', 'name']);

        $templates = PizzaSizeTemplate::query()
            ->where('organization_id', $orgId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'flavors_allowed', 'slice_count', 'diameter_cm', 'catalog_class_id'])
            ->map(fn($t): array => [
                'id'              => (int) $t->id,
                'name'            => $t->name,
                'flavor_count'    => $this->resolveFlavorCount($t->name),
                'slice_count'     => (int) $t->slice_count,
                'diameter_cm'     => (float) $t->diameter_cm,
            ])
            ->filter(fn(array $t): bool => in_array((int) $t['flavor_count'], [2, 3], true))
            ->values()
            ->all();

        $pizzaClassIdFromTemplates = PizzaSizeTemplate::query()
            ->where('organization_id', $orgId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->whereNotNull('catalog_class_id')
            ->value('catalog_class_id');

        $pizzaClassId = $pizzaClassIdFromTemplates !== null
            ? (int) $pizzaClassIdFromTemplates
            : ($pizzaClass?->id ? (int) $pizzaClass->id : null);

        $progressImages = [
            'plate' => '/images/prato.png',
            'half' => '/images/meia.png',
            'oneThird' => '/images/um-terco.png',
            'twoThirds' => '/images/dois-terco.png',
            'full' => '/images/inteira.png',
        ];

        if ($pizzaClassId === null) {
            return [
                'templates'    => $templates,
                'products'     => [],
                'pizzaClassId' => null,
                'additionals'  => [],
                'progressImages' => $progressImages,
            ];
        }

        $products = Product::query()
            ->tenant($orgId, $unitId)
            ->where('active', true)
            ->where('catalog_class_id', $pizzaClassId)
            ->with([
                'sizes'           => fn($q) => $q->where('active', true)->orderBy('sort_order'),
                'catalogSubclass' => fn($q) => $q->select(['id', 'name', 'sort_order']),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Product $product): array {
                // Mapeia flavors_allowed → preço para que o frontend calcule
                // a fração correta de cada sabor
                $pricesByFlavors = [];
                foreach ($product->sizes as $size) {
                    if ($size->flavors_allowed !== null) {
                        $pricesByFlavors[(int) $size->flavors_allowed] = (float) $size->price;
                    }
                }

                return [
                    'id'                       => (int) $product->id,
                    'name'                     => $product->name,
                    'image'                    => $product->cover_url,
                    'basePrice'                => (float) $product->price,
                    'pricesByFlavors'          => $pricesByFlavors,
                    'catalog_subclass_id'      => $product->catalog_subclass_id !== null ? (int) $product->catalog_subclass_id : null,
                    'catalog_subclass_name'    => $product->catalogSubclass?->name ?? null,
                    'catalog_subclass_sort'    => $product->catalogSubclass?->sort_order ?? 9999,
                ];
            })
            // Ordena por subclasse (sort_order) e depois alfabeticamente
            ->sortBy([
                fn($a, $b) => $a['catalog_subclass_sort'] <=> $b['catalog_subclass_sort'],
                fn($a, $b) => strcmp($a['name'], $b['name']),
            ])
            ->values()
            ->all();

        $additionals = ProductAdditional::query()
            ->tenant($orgId, $unitId)
            ->where('active', true)
            ->where('catalog_class_id', $pizzaClassId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'catalog_subclass_id'])
            ->map(fn($a): array => [
                'id'                  => (int) $a->id,
                'name'                => $a->name,
                'price'               => (float) $a->price,
                'catalog_subclass_id' => $a->catalog_subclass_id !== null ? (int) $a->catalog_subclass_id : null,
            ])
            ->values()
            ->all();

        return [
            'templates'    => $templates,
            'products'     => $products,
            'pizzaClassId' => $pizzaClassId,
            'additionals'  => $additionals,
            'progressImages' => $progressImages,
        ];
    }

    /**
     * Valida a seleção, calcula preço fracionado e adiciona ao carrinho.
     *
     * Regra de preço: cada sabor contribui com (seu_preco / flavors_allowed).
     * O preço do sabor vem de ProductSize com flavors_allowed igual ao template;
     * se não houver registro correspondente, usa product.price como fallback.
     *
     * @param array{
     *   template_id: int,
     *   selected_flavor_count?: int,
     *   selected_product_ids: int[],
     *   selected_additional_id: ?string
     * } $validated
     * @return array{cart: array<string,mixed>, lineKey: string}
     */
    public function addToCart(TenantContext $tc, array $validated): array
    {
        $orgId  = $tc->organizationId();
        $unitId = $tc->unitId();

        $template = PizzaSizeTemplate::query()
            ->where('organization_id', $orgId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->findOrFail((int) $validated['template_id']);

        $requestedFlavorCount = isset($validated['selected_flavor_count'])
            ? (int) $validated['selected_flavor_count']
            : null;

        $flavorsAllowed  = $requestedFlavorCount ?? $this->resolveFlavorCount($template->name);
        $selectedIds     = array_map('intval', (array) ($validated['selected_product_ids'] ?? []));
        $additionalIdRaw = trim((string) ($validated['selected_additional_id'] ?? 'none'));

        if (! in_array($flavorsAllowed, [2, 3], true)) {
            throw new \DomainException('Este tamanho suporta somente 2 ou 3 sabores.');
        }

        $this->domain->validateSlotCount($flavorsAllowed, $selectedIds);

        $products = Product::query()
            ->tenant($orgId, $unitId)
            ->where('active', true)
            ->whereIn('id', $selectedIds)
            ->with(['sizes' => fn($q) => $q->where('active', true)])
            ->get()
            ->keyBy('id');

        $slotPrices  = [];
        $flavorNames = [];

        foreach ($selectedIds as $productId) {
            /** @var Product|null $product */
            $product = $products->get($productId);

            if (!$product) {
                throw new \DomainException('Sabor não encontrado: ' . $productId);
            }

            // Busca ProductSize com flavors_allowed = flavors do template (preço cheio daquele tamanho)
            $matchedSize = $product->sizes->firstWhere('flavors_allowed', $flavorsAllowed);
            $fullPrice   = $matchedSize ? (float) $matchedSize->price : (float) $product->price;

            // A fração é calculada pelo Domain: fullPrice / flavors_allowed
            $slotPrices[]  = $fullPrice / $flavorsAllowed;
            $flavorNames[] = $product->name;
        }

        $pizzaTotal = $this->domain->calculateTotalPrice($slotPrices);

        // Resolve adicional
        $additionalPrice = 0.0;
        $additionalName  = '';
        $additionalId    = 'none';

        if ($additionalIdRaw !== '' && $additionalIdRaw !== 'none') {
            $additional = ProductAdditional::query()
                ->tenant($orgId, $unitId)
                ->where('active', true)
                ->find((int) $additionalIdRaw);

            if ($additional) {
                $additionalPrice = (float) $additional->price;
                $additionalName  = $additional->name;
                $additionalId    = (string) $additional->id;
            }
        }

        $lineKey = $this->domain->buildLineKey((int) $template->id, $selectedIds, $additionalId);
        $summary = $this->domain->buildSummary($template->name, $flavorNames, $additionalName);

        $cart = $this->cartService->addPizzaBuilderItem(
            lineKey: $lineKey,
            templateId: (int) $template->id,
            templateName: $template->name,
            flavorNames: $flavorNames,
            pizzaPrice: $pizzaTotal,
            additionalId: $additionalId,
            additionalName: $additionalName,
            additionalPrice: $additionalPrice,
            summary: $summary,
        );

        return [
            'cart'    => $cart,
            'lineKey' => $lineKey,
        ];
    }

    private function resolveFlavorCount(string $templateName): int
    {
        $normalized = mb_strtolower(trim($templateName));

        if (str_contains($normalized, 'meio a meio') || str_contains($normalized, '1/2')) {
            return 2;
        }

        if (
            str_contains($normalized, '3 sabores')
            || str_contains($normalized, 'tres sabores')
            || str_contains($normalized, '3 sabor')
            || str_contains($normalized, '1/3')
            || str_contains($normalized, 'terco')
            || str_contains($normalized, 'terço')
        ) {
            return 3;
        }

        // Regra fixa padrão: quando não houver marcador no nome, assume meio a meio.
        return 2;
    }
}
