<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Beverage;
use App\Models\DailyPromotion;
use App\Models\Product;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DailyPromotionController extends Controller
{
    public function edit(TenantContext $tenantContext): View
    {
        $today = now()->toDateString();

        $promotion = DailyPromotion::query()->firstOrCreate(
            [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
                'promotion_date' => $today,
            ],
            [
                'title' => 'Promocao do dia',
                'description' => null,
                'combo_price' => null,
                'combo_compare_price' => null,
                'active' => false,
            ]
        );

        $products = Product::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $beverages = Beverage::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->orderBy('brand')
            ->orderBy('name')
            ->get();

        $selectedProductId = $promotion->products()->value('products.id');
        $selectedBeverageId = $promotion->beverages()->value('beverages.id');

        return view('adm.promocoes.edit', compact(
            'promotion',
            'products',
            'beverages',
            'selectedProductId',
            'selectedBeverageId'
        ));
    }

    public function update(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $today = now()->toDateString();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'combo_price' => ['nullable', 'numeric', 'min:0'],
            'active' => ['sometimes', 'boolean'],
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(static function ($query) use ($tenantContext) {
                    $query
                        ->where('organization_id', $tenantContext->organizationId())
                        ->where('unit_id', $tenantContext->unitId())
                        ->where('active', true);
                }),
            ],
            'beverage_id' => [
                'required',
                'integer',
                Rule::exists('beverages', 'id')->where(static function ($query) use ($tenantContext) {
                    $query
                        ->where('organization_id', $tenantContext->organizationId())
                        ->where('unit_id', $tenantContext->unitId())
                        ->where('active', true);
                }),
            ],
        ]);

        $product = Product::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->findOrFail((int) $data['product_id']);

        $beverage = Beverage::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->findOrFail((int) $data['beverage_id']);

        // Preço de referência do produto: maior valor ativo em product_price para este produto.
        // Caso não haja registros de preço, usa o preço base do produto.
        $maxProductPrice = $product->sizes()
            ->where('active', true)
            ->max('price');

        $referenceProductPrice = $maxProductPrice !== null
            ? (float) $maxProductPrice
            : (float) $product->price;

        $comboComparePrice = $referenceProductPrice + (float) $beverage->price;

        $promotion = DailyPromotion::query()->updateOrCreate(
            [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
                'promotion_date' => $today,
            ],
            [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'combo_price' => $data['combo_price'] ?? null,
                'combo_compare_price' => $comboComparePrice,
                'active' => (bool) ($data['active'] ?? false),
            ]
        );

        $promotion->products()->sync([$product->id]);
        $promotion->beverages()->sync([$beverage->id]);

        return back()->with('success', 'Promocao do dia atualizada com sucesso.');
    }
}
