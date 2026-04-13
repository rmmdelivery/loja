<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Beverage;
use App\Models\DailyPromotion;
use App\Models\Product;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $selectedProductIds = $promotion->products()->pluck('products.id')->all();
        $selectedBeverageIds = $promotion->beverages()->pluck('beverages.id')->all();

        return view('adm.promocoes.edit', compact(
            'promotion',
            'products',
            'beverages',
            'selectedProductIds',
            'selectedBeverageIds'
        ));
    }

    public function update(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $today = now()->toDateString();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'combo_price' => ['nullable', 'numeric', 'min:0'],
            'combo_compare_price' => ['nullable', 'numeric', 'min:0'],
            'active' => ['sometimes', 'boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'beverage_ids' => ['nullable', 'array'],
            'beverage_ids.*' => ['integer', 'exists:beverages,id'],
        ]);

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
                'combo_compare_price' => $data['combo_compare_price'] ?? null,
                'active' => (bool) ($data['active'] ?? false),
            ]
        );

        $productIds = collect($data['product_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->all();

        $beverageIds = collect($data['beverage_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->all();

        // Garantia de tenant para evitar associacao cruzada entre filiais.
        $validProductIds = Product::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->whereIn('id', $productIds)
            ->pluck('id')
            ->all();

        $validBeverageIds = Beverage::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->whereIn('id', $beverageIds)
            ->pluck('id')
            ->all();

        $promotion->products()->sync($validProductIds);
        $promotion->beverages()->sync($validBeverageIds);

        return back()->with('success', 'Promocao do dia atualizada com sucesso.');
    }
}
