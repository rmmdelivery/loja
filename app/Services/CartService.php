<?php

namespace App\Services;

use App\Models\Beverage;
use App\Models\Product;
use App\Domain\Cart\CartDomain;
use Illuminate\Database\Eloquent\Model;

class CartService
{
    private const CART_TTL_MINUTES = 5;

    public function __construct(private readonly CartDomain $domain) {}

    /**
     * @return array{items: array<int, array{id:int,name:string,price:float,image:?string,qty:int}>, subtotal: float, count: int}
     */
    public function getCart(): array
    {
        $cart = session('cart');

        if (! is_array($cart)) {
            return $this->emptyCart();
        }

        if ($this->cartExpired($cart)) {
            $this->clear();

            return $this->emptyCart();
        }

        $items = is_array($cart['items'] ?? null) ? $cart['items'] : [];
        if ($items === []) {
            return $this->emptyCart();
        }

        $normalizedCart = $this->domain->recalculate($items);

        return $this->touchCart($normalizedCart);
    }

    /**
     * @return array{items: array<int, array{id:int,name:string,price:float,image:?string,qty:int}>, subtotal: float, count: int}
     */
    public function add(Model $item, int $qty): array
    {
        $qty = $this->domain->normalizeAddQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        // Suporta tanto Product quanto Beverage
        // stock null ou 0 = sem controle de estoque (ilimitado)
        $stock = $item->stock ?: 999;

        $lineKey = $this->lineKeyFor($item);
        $lineType = $this->lineTypeFor($item);

        $line = $items[$lineKey] ?? $items[$item->id] ?? [
            'key' => $lineKey,
            'id' => $item->id,
            'name' => $item->name,
            'price' => $item instanceof Product
                ? (float) $item->display_price
                : (float) $item->price,
            'image' => $item->cover_url,
            'qty' => 0,
            'type' => $lineType,
        ];

        $line['key'] = $lineKey;
        $line['type'] = $lineType;
        $line['qty'] = $this->domain->applyStockLimit(
            (int) $line['qty'] + $qty,
            $stock
        );

        unset($items[$item->id]);
        $items[$lineKey] = $line;

        return $this->storeCart($items);
    }

    /**
     * @param array{size_id:int,size_name:string,size_price:float,additional_id:?string,additional_name:?string,additional_price:float} $selection
     * @return array{cart: array{items: array<int|string, array<string,mixed>>, subtotal: float, count: int}, lineKey: string}
     */
    public function addConfiguredProduct(Product $product, array $selection, int $qty): array
    {
        $qty = $this->domain->normalizeAddQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        $lineKey = $this->buildConfiguredProductLineKey($product, $selection);
        $unitPrice = max(0, (float) ($selection['size_price'] ?? 0)) + max(0, (float) ($selection['additional_price'] ?? 0));

        $line = $items[$lineKey] ?? [
            'key' => $lineKey,
            'id' => (int) $product->id,
            'name' => $product->name,
            'price' => $unitPrice,
            'image' => $product->cover_url,
            'qty' => 0,
            'type' => 'configured_product',
            'size_id' => (int) ($selection['size_id'] ?? 0),
            'size_name' => (string) ($selection['size_name'] ?? ''),
            'size_price' => (float) ($selection['size_price'] ?? 0),
            'additional_id' => (string) ($selection['additional_id'] ?? 'none'),
            'additional_name' => (string) ($selection['additional_name'] ?? ''),
            'additional_price' => (float) ($selection['additional_price'] ?? 0),
            'summary' => $this->buildConfiguredProductSummary($selection),
        ];

        $line['price'] = $unitPrice;
        // stock null ou 0 = sem controle de estoque (ilimitado)
        $line['qty'] = $this->domain->applyStockLimit((int) $line['qty'] + $qty, $product->stock ?: 999);
        $line['size_id'] = (int) ($selection['size_id'] ?? 0);
        $line['size_name'] = (string) ($selection['size_name'] ?? '');
        $line['size_price'] = (float) ($selection['size_price'] ?? 0);
        $line['additional_id'] = (string) ($selection['additional_id'] ?? 'none');
        $line['additional_name'] = (string) ($selection['additional_name'] ?? '');
        $line['additional_price'] = (float) ($selection['additional_price'] ?? 0);
        $line['summary'] = $this->buildConfiguredProductSummary($selection);

        $items[$lineKey] = $line;

        $cart = $this->storeCart($items);

        return [
            'cart' => $cart,
            'lineKey' => $lineKey,
        ];
    }

    /**
     * @return array{items: array<int, array{id:int,name:string,price:float,image:?string,qty:int}>, subtotal: float, count: int}
     */
    public function update(Model $item, int $qty): array
    {
        $qty = $this->domain->normalizeUpdateQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        $lineKey = $this->lineKeyFor($item);

        if (isset($items[$lineKey]) || isset($items[$item->id])) {
            $resolvedKey = isset($items[$lineKey]) ? $lineKey : (string) $item->id;

            if ($qty === 0) {
                unset($items[$resolvedKey]);
            } else {
                $stock = $item->stock ?? 999; // Bebidas não têm stock
                $items[$resolvedKey]['key'] = $lineKey;
                $items[$resolvedKey]['type'] = $this->lineTypeFor($item);
                $items[$resolvedKey]['qty'] = $this->domain->applyStockLimit($qty, $stock);

                if ($resolvedKey !== $lineKey) {
                    $items[$lineKey] = $items[$resolvedKey];
                    unset($items[$resolvedKey]);
                }
            }
        }

        return $this->storeCart($items);
    }

    public function remove(Model $item): void
    {
        $cart = $this->getCart();
        $items = $cart['items'];

        unset($items[$this->lineKeyFor($item)]);
        unset($items[$item->id]);

        $this->storeCart($items);
    }

    /**
     * Adiciona uma linha de combo com preco exclusivo da promocao.
     */
    public function addPromotionCombo(
        int $promotionId,
        string $name,
        float $comboPrice,
        ?string $image,
        int $qty,
        int $productId = 0,
        ?string $sizeLabel = null
    ): array {
        $qty = $this->domain->normalizeAddQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        $lineId = 'combo-' . $promotionId;

        $line = $items[$lineId] ?? [
            'key'        => $lineId,
            'id'         => $lineId,
            'product_id' => $productId,
            'name'       => $name,
            'price'      => max(0, $comboPrice),
            'image'      => $image,
            'qty'        => 0,
            'type'       => 'promotion_combo',
            'size_label' => $sizeLabel,
        ];

        $line['qty'] = (int) $line['qty'] + $qty;
        $line['size_label'] = $sizeLabel;
        $items[$lineId] = $line;

        return $this->storeCart($items);
    }

    public function addCatalogCombo(
        int $comboId,
        string $name,
        float $comboPrice,
        ?string $image,
        ?string $summary,
        int $qty,
        float $extraPrice = 0,
        ?string $lineSuffix = null
    ): array {
        $qty = $this->domain->normalizeAddQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        $basePrice = max(0, $comboPrice);
        $normalizedExtraPrice = max(0, $extraPrice);
        $lineId = 'combo-catalog-' . $comboId . ($lineSuffix ? '-' . $lineSuffix : '');

        $line = $items[$lineId] ?? [
            'key' => $lineId,
            'id' => $lineId,
            'name' => $name,
            'price' => round($basePrice + $normalizedExtraPrice, 2),
            'image' => $image,
            'qty' => 0,
            'type' => 'catalog_combo',
            'summary' => $summary,
            'base_price' => $basePrice,
            'extra_price' => $normalizedExtraPrice,
        ];

        $line['price'] = round($basePrice + $normalizedExtraPrice, 2);
        $line['base_price'] = $basePrice;
        $line['extra_price'] = $normalizedExtraPrice;
        $line['qty'] = (int) $line['qty'] + $qty;
        $line['summary'] = $summary;
        $items[$lineId] = $line;

        return $this->storeCart($items);
    }

    public function updateByKey(string $lineId, int $qty): array
    {
        $qty = $this->domain->normalizeUpdateQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        if (isset($items[$lineId])) {
            if ($qty === 0) {
                unset($items[$lineId]);
            } else {
                $items[$lineId]['qty'] = $qty;
            }
        }

        return $this->storeCart($items);
    }

    public function removeByKey(string $lineId): void
    {
        $cart = $this->getCart();
        $items = $cart['items'];

        unset($items[$lineId]);

        $this->storeCart($items);
    }

    /**
     * Adiciona uma pizza montada (multi-sabor fracionado) ao carrinho.
     *
     * @param string[] $flavorNames
     * @return array{items: array<int|string, array<string,mixed>>, subtotal: float, count: int}
     */
    public function addPizzaBuilderItem(
        string $lineKey,
        int $templateId,
        string $templateName,
        array $flavorNames,
        float $pizzaPrice,
        string $additionalId,
        string $additionalName,
        float $additionalPrice,
        string $summary,
        int $qty = 1,
    ): array {
        $qty = $this->domain->normalizeAddQuantity($qty);

        $cart = $this->getCart();
        $items = $cart['items'];

        $unitPrice = round($pizzaPrice + $additionalPrice, 2);

        $line = $items[$lineKey] ?? [
            'key'              => $lineKey,
            'id'               => $lineKey,
            'name'             => 'Pizza Montada',
            'price'            => $unitPrice,
            'image'            => null,
            'qty'              => 0,
            'type'             => 'pizza_builder',
            'template_id'      => $templateId,
            'template_name'    => $templateName,
            'flavor_names'     => $flavorNames,
            'additional_id'    => $additionalId,
            'additional_name'  => $additionalName,
            'additional_price' => $additionalPrice,
            'summary'          => $summary,
        ];

        $line['price']            = $unitPrice;
        $line['flavor_names']     = $flavorNames;
        $line['additional_id']    = $additionalId;
        $line['additional_name']  = $additionalName;
        $line['additional_price'] = $additionalPrice;
        $line['summary']          = $summary;
        $line['qty']              = (int) $line['qty'] + $qty;

        $items[$lineKey] = $line;

        return $this->storeCart($items);
    }

    public function clear(): void
    {
        session()->forget('cart');
    }

    public function lineKeyFor(Model $item): string
    {
        return $this->lineTypeFor($item) . '-' . $item->getKey();
    }

    /**
     * @param array{size_id:int,additional_id:?string} $selection
     */
    private function buildConfiguredProductLineKey(Product $product, array $selection): string
    {
        $additionalId = (string) ($selection['additional_id'] ?? 'none');

        return sprintf(
            'configured-%d-size-%d-additional-%s',
            (int) $product->id,
            (int) ($selection['size_id'] ?? 0),
            $additionalId === '' ? 'none' : $additionalId
        );
    }

    /**
     * @param array{size_name:string,additional_name:?string} $selection
     */
    private function buildConfiguredProductSummary(array $selection): string
    {
        $sizeName = trim((string) ($selection['size_name'] ?? ''));
        $additionalName = trim((string) ($selection['additional_name'] ?? ''));

        if ($sizeName === '') {
            return $additionalName;
        }

        if ($additionalName === '') {
            return $sizeName;
        }

        return $sizeName . ' • ' . $additionalName;
    }

    private function lineTypeFor(Model $item): string
    {
        return $item instanceof Beverage ? 'beverage' : 'product';
    }

    /**
     * @param array<int|string, array<string,mixed>> $items
     * @return array{items: array<int|string, array<string,mixed>>, subtotal: float, count: int, updated_at?: ?string, expires_at?: ?string}
     */
    private function storeCart(array $items): array
    {
        if ($items === []) {
            $this->clear();

            return $this->emptyCart();
        }

        $cart = $this->domain->recalculate($items);

        return $this->touchCart($cart);
    }

    /**
     * @param array{items?: array<int|string, array<string,mixed>>, subtotal?: float|int, count?: int, updated_at?: ?string, expires_at?: ?string} $cart
     * @return array{items: array<int|string, array<string,mixed>>, subtotal: float, count: int, updated_at: string, expires_at: string}
     */
    private function touchCart(array $cart): array
    {
        $now = now();

        $cart['updated_at'] = $now->toIso8601String();
        $cart['expires_at'] = $now->copy()->addMinutes(self::CART_TTL_MINUTES)->toIso8601String();

        session(['cart' => $cart]);

        return $cart;
    }

    /**
     * @param array{expires_at?: mixed} $cart
     */
    private function cartExpired(array $cart): bool
    {
        $expiresAt = $cart['expires_at'] ?? null;

        if (! is_string($expiresAt) || trim($expiresAt) === '') {
            return false;
        }

        return now()->greaterThan(now()->parse($expiresAt));
    }

    /**
     * @return array{items: array<int|string, array<string,mixed>>, subtotal: float, count: int, updated_at: ?string, expires_at: ?string}
     */
    private function emptyCart(): array
    {
        return [
            'items' => [],
            'subtotal' => 0.0,
            'count' => 0,
            'updated_at' => null,
            'expires_at' => null,
        ];
    }
}
