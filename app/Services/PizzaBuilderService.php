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
     *   templates: array<int, array{id:int,name:string,flavors_allowed:int,slice_count:int,diameter_cm:float}>,
     *   products: array<int, array{id:int,name:string,image:?string,basePrice:float,pricesByFlavors:array<int,float>}>,
     *   pizzaClassId: ?int,
     *   additionals: array<int, array{id:int,name:string,price:float}>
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
            ->where('flavors_allowed', '>', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'flavors_allowed', 'slice_count', 'diameter_cm', 'catalog_class_id'])
            ->map(fn($t): array => [
                'id'              => (int) $t->id,
                'name'            => $t->name,
                'flavors_allowed' => (int) $t->flavors_allowed,
                'slice_count'     => (int) $t->slice_count,
                'diameter_cm'     => (float) $t->diameter_cm,
            ])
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

        if ($pizzaClassId === null) {
            return [
                'templates'    => $templates,
                'products'     => [],
                'pizzaClassId' => null,
                'additionals'  => [],
            ];
        }

        $products = Product::query()
            ->tenant($orgId, $unitId)
            ->where('active', true)
            ->where('catalog_class_id', $pizzaClassId)
            ->with(['sizes' => fn($q) => $q->where('active', true)->orderBy('sort_order')])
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
                    'id'              => (int) $product->id,
                    'name'            => $product->name,
                    'image'           => $product->cover_url,
                    'basePrice'       => (float) $product->price,
                    'pricesByFlavors' => $pricesByFlavors,
                ];
            })
            ->values()
            ->all();

        $additionals = ProductAdditional::query()
            ->tenant($orgId, $unitId)
            ->where('active', true)
            ->where('catalog_class_id', $pizzaClassId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'price'])
            ->map(fn($a): array => [
                'id'    => (int) $a->id,
                'name'  => $a->name,
                'price' => (float) $a->price,
            ])
            ->values()
            ->all();

        return [
            'templates'    => $templates,
            'products'     => $products,
            'pizzaClassId' => $pizzaClassId,
            'additionals'  => $additionals,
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

        $flavorsAllowed  = (int) $template->flavors_allowed;
        $selectedIds     = array_map('intval', (array) ($validated['selected_product_ids'] ?? []));
        $additionalIdRaw = trim((string) ($validated['selected_additional_id'] ?? 'none'));

        if ($flavorsAllowed <= 1) {
            throw new \DomainException('Este tamanho não permite montagem de múltiplos sabores.');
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
}
