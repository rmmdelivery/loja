<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Beverage;
use App\Models\DailyPromotion;
use App\Models\Product;
use App\Models\ProductSize;
use App\Services\WelcomePageService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DailyPromotionController extends Controller
{
    public function __construct(
        private readonly WelcomePageService $welcomePageService,
    ) {}

    public function edit(TenantContext $tenantContext): View
    {
        $today = now()->toDateString();
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $promotion = DailyPromotion::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->latest('id')
            ->first();

        if (! $promotion) {
            $promotion = DailyPromotion::query()->create([
                'organization_id' => $organizationId,
                'unit_id' => $unitId,
                'promotion_date' => $today,
                'title' => 'Promocao do dia',
                'description' => null,
                'combo_price' => null,
                'combo_compare_price' => null,
                'active' => false,
            ]);
        }

        DailyPromotion::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->whereKeyNot($promotion->id)
            ->delete();

        $products = Product::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->with([
                'sizes' => fn($query) => $query
                    ->where('active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->orderBy('name')
            ->get();

        $beverages = Beverage::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->orderBy('brand')
            ->orderBy('name')
            ->get();

        $availableProductPriceOptions = ProductSize::query()
            ->select('slug', 'name')
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->whereHas('product', static function ($query) {
                $query->where('active', true);
            })
            ->orderBy('name')
            ->orderBy('slug')
            ->get()
            ->unique('slug')
            ->values();

        $selectedProductId = $promotion->products()
            ->wherePivot('organization_id', $tenantContext->organizationId())
            ->wherePivot('unit_id', $tenantContext->unitId())
            ->value('products.id');
        $selectedBeverageId = $promotion->beverages()
            ->wherePivot('organization_id', $tenantContext->organizationId())
            ->wherePivot('unit_id', $tenantContext->unitId())
            ->value('beverages.id');
        $selectedProductPriceSlug = old('product_price_slug');

        return view('adm.promocoes.edit', compact(
            'promotion',
            'products',
            'beverages',
            'availableProductPriceOptions',
            'selectedProductId',
            'selectedBeverageId',
            'selectedProductPriceSlug'
        ));
    }

    public function update(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $today = now()->toDateString();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'combo_price' => ['nullable', 'numeric', 'min:0'],
            'product_price_slug' => ['nullable', 'string', 'max:100'],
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

        $selectedPrice = null;

        if (filled($data['product_price_slug'] ?? null)) {
            $selectedPrice = ProductSize::query()
                ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
                ->where('product_id', $product->id)
                ->where('active', true)
                ->where('slug', (string) $data['product_price_slug'])
                ->first();
        }

        $maxProductPrice = $product->sizes()
            ->where('active', true)
            ->max('price');

        if ($selectedPrice === null && $maxProductPrice === null) {
            throw ValidationException::withMessages([
                'product_id' => 'Produto selecionado sem preço ativo cadastrado em product_price.',
            ]);
        }

        $referenceProductPrice = $selectedPrice !== null
            ? (float) $selectedPrice->price
            : (float) $maxProductPrice;

        $comboComparePrice = $referenceProductPrice + (float) $beverage->price;

        $promotion = DailyPromotion::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->latest('id')
            ->first();

        if (! $promotion) {
            $promotion = new DailyPromotion([
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
            ]);
        }

        $promotion->fill([
            'promotion_date' => $today,
            'title' => $data['title'],
            'description' => $this->normalizePromotionDescription($data['description'] ?? null),
            'combo_price' => $data['combo_price'] ?? null,
            'combo_compare_price' => $comboComparePrice,
            'active' => (bool) ($data['active'] ?? false),
        ]);
        $promotion->save();

        DailyPromotion::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->whereKeyNot($promotion->id)
            ->delete();

        $promotion->products()->sync([
            $product->id => [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
            ],
        ]);
        $promotion->beverages()->sync([
            $beverage->id => [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
            ],
        ]);

        $this->welcomePageService->forgetTenantCache(
            $tenantContext->organizationId(),
            $tenantContext->unitId()
        );

        return back()->with('success', 'Promocao do dia atualizada com sucesso.');
    }

    private function normalizePromotionDescription(?string $description): ?string
    {
        $value = trim((string) ($description ?? ''));

        if ($value === '') {
            return null;
        }

        // Normalize volume labels like "1 L" -> "1L" and "350 ml" -> "350ml".
        $value = (string) preg_replace('/(\d)\s+(L|ml)\b/u', '$1$2', $value);

        return $value;
    }
}
