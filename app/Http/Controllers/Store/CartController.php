<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddCartItemRequest;
use App\Http\Requests\Store\UpdateCartItemRequest;
use App\Models\DailyPromotion;
use App\Models\Product;
use App\Models\Beverage;
use App\Services\CartService;
use App\Support\Tenancy\TenantContext;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService)
    {
    }

    public function index()
    {
        $cart = $this->cartService->getCart();

        return view('cart.index', compact('cart'));
    }

    public function add(AddCartItemRequest $request, string $produto)
    {
        // Tenta carregar como Product primeiro, depois como Beverage
        $item = Product::find($produto) ?? Beverage::find($produto);
        
        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }
        
        $this->cartService->add($item, (int) $request->validated('qty', 1));

        $itemType = $item instanceof Beverage ? 'Bebida' : 'Produto';
        return redirect()->route('cart.index')->with('status', $itemType . ' adicionado ao carrinho.');
    }

    public function addPromotionCombo(AddCartItemRequest $request, TenantContext $tenantContext)
    {
        $promotion = DailyPromotion::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->where('promotion_date', now()->toDateString())
            ->where('active', true)
            ->with([
                'products' => fn ($q) => $q->tenant($tenantContext->organizationId(), $tenantContext->unitId())->where('active', true),
                'beverages' => fn ($q) => $q->tenant($tenantContext->organizationId(), $tenantContext->unitId())->where('active', true),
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

        $comboName = sprintf('Combo do Dia: %s + %s %s', $product->name, $beverage->brand, $beverage->name);
        $comboImage = $product->cover_url;

        $this->cartService->addPromotionCombo(
            (int) $promotion->id,
            $comboName,
            (float) $promotion->combo_price,
            $comboImage,
            (int) $request->validated('qty', 1)
        );

        return redirect()->route('cart.index')->with('status', 'Combo promocional adicionado ao carrinho.');
    }

    public function update(UpdateCartItemRequest $request, string $produto)
    {
        if (str_starts_with($produto, 'combo-')) {
            $this->cartService->updateByKey($produto, (int) $request->validated('qty'));
            return back();
        }

        // Tenta carregar como Product primeiro, depois como Beverage
        $item = Product::find($produto) ?? Beverage::find($produto);
        
        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }
        
        $this->cartService->update($item, (int) $request->validated('qty'));

        return back();
    }

    public function remove(string $produto)
    {
        if (str_starts_with($produto, 'combo-')) {
            $this->cartService->removeByKey($produto);
            return back();
        }

        // Tenta carregar como Product primeiro, depois como Beverage
        $item = Product::find($produto) ?? Beverage::find($produto);
        
        if (!$item) {
            abort(404, 'Produto ou bebida não encontrada.');
        }
        
        $this->cartService->remove($item);

        return back();
    }

    public function clear()
    {
        $this->cartService->clear();

        return back();
    }
}
