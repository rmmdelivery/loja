<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Beverage;
use App\Models\Product;
use App\Services\CartService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

class BeverageSelectionController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function show(string $produto, TenantContext $tenantContext)
    {
        $pizza = Product::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->find($produto);

        if (! $pizza) {
            abort(404);
        }

        $bebidas = Beverage::where('active', true)
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->latest()
            ->get();

        return view('store.beverage-selection', compact('pizza', 'bebidas'));
    }

    public function proceed(Request $request, string $produto, TenantContext $tenantContext)
    {
        $pizza = Product::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->find($produto);

        if (! $pizza) {
            return redirect()->route('home')->with('error', 'Produto não encontrado.');
        }

        $this->cartService->add($pizza, 1);

        $bebidaId = $request->input('beverage_id');
        if ($bebidaId) {
            $beverage = Beverage::where('active', true)
                ->where('organization_id', $tenantContext->organizationId())
                ->where('unit_id', $tenantContext->unitId())
                ->find($bebidaId);

            if ($beverage) {
                $this->cartService->add($beverage, 1);
            }
        }

        return redirect()->route('cart.index')->with('status', 'Itens adicionados ao carrinho.');
    }
}
