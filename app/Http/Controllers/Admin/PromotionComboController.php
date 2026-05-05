<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Beverage;
use App\Models\Organization;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\PromotionCombo;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PromotionComboController extends Controller
{
    public function index(TenantContext $tenantContext): View
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $combos = PromotionCombo::query()
            ->tenant($organizationId, $unitId)
            ->with(['items.product', 'items.beverage'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        return view('adm.combos.index', compact('combos'));
    }

    public function create(TenantContext $tenantContext): View
    {
        [$products, $beverages] = $this->loadCatalog($tenantContext);

        return view('adm.combos.create', compact('products', 'beverages'));
    }

    public function edit(TenantContext $tenantContext, PromotionCombo $combo): View
    {
        $this->authorizeTenantCombo($combo, $tenantContext);

        $combo->load(['items.product', 'items.beverage']);

        [$products, $beverages] = $this->loadCatalog($tenantContext);

        return view('adm.combos.edit', compact('combo', 'products', 'beverages'));
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $data = $this->validatePayload($request);
        $this->assertActiveComboLimit($tenantContext, null, (bool) ($data['active'] ?? false));

        $combo = PromotionCombo::query()->create([
            'organization_id' => $tenantContext->organizationId(),
            'unit_id' => $tenantContext->unitId(),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'combo_price' => $data['combo_price'],
            'combo_compare_price' => null,
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => (bool) ($data['active'] ?? false),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        $comparePrice = $this->syncItems($combo, $data, $tenantContext);
        $combo->update(['combo_compare_price' => $comparePrice ?: null]);

        return redirect()->route('adm.combos.index')->with('success', 'Combo criado com sucesso.');
    }

    public function update(Request $request, TenantContext $tenantContext, PromotionCombo $combo): RedirectResponse
    {
        $this->authorizeTenantCombo($combo, $tenantContext);

        $data = $this->validatePayload($request);
        $this->assertActiveComboLimit($tenantContext, $combo, (bool) ($data['active'] ?? false));

        $combo->fill([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'combo_price' => $data['combo_price'],
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => (bool) ($data['active'] ?? false),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);
        $combo->save();

        $comparePrice = $this->syncItems($combo, $data, $tenantContext);
        $combo->update(['combo_compare_price' => $comparePrice ?: null]);

        return redirect()->route('adm.combos.index')->with('success', 'Combo atualizado com sucesso.');
    }

    public function destroy(TenantContext $tenantContext, PromotionCombo $combo): RedirectResponse
    {
        $this->authorizeTenantCombo($combo, $tenantContext);

        $combo->delete();

        return back()->with('success', 'Combo removido com sucesso.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'name'         => ['required', 'string', 'max:140'],
            'description'  => ['nullable', 'string', 'max:500'],
            'combo_price'  => ['required', 'numeric', 'min:0'],
            'sort_order'   => ['nullable', 'integer', 'min:0', 'max:9999'],
            'active'       => ['sometimes', 'boolean'],
            'starts_at'    => ['nullable', 'date'],
            'ends_at'      => ['nullable', 'date', 'after_or_equal:starts_at'],
            'product_ids'   => ['required', 'array', 'min:2', 'max:3'],
            'product_ids.*' => ['integer', 'min:1'],
            'product_qtys'  => ['nullable', 'array'],
            'product_qtys.*' => ['integer', 'min:1', 'max:99'],
            'beverage_ids'   => ['nullable', 'array', 'max:2'],
            'beverage_ids.*' => ['integer', 'min:1'],
            'beverage_qtys'  => ['nullable', 'array'],
            'beverage_qtys.*' => ['integer', 'min:1', 'max:99'],
        ]);
    }

    /**
     * Grava os itens do combo e retorna o preço de referência calculado (soma produto×qty + bebida×qty).
     */
    private function syncItems(PromotionCombo $combo, array $data, TenantContext $tenantContext): float
    {
        $organizationId = $tenantContext->organizationId();
        $unitId         = $tenantContext->unitId();

        $combo->items()->delete();

        $sortOrder    = 0;
        $comparePrice = 0.0;

        foreach ($data['product_ids'] ?? [] as $productId) {
            $productId = (int) $productId;
            $product   = Product::query()
                ->tenant($organizationId, $unitId)
                ->where('active', true)
                ->withMin(['sizes as combo_product_price' => static function ($query) use ($organizationId, $unitId): void {
                    $query->tenant($organizationId, $unitId)->where('active', true);
                }], 'price')
                ->find($productId);

            if (! $product) {
                continue;
            }

            if ($product->combo_product_price === null) {
                throw ValidationException::withMessages([
                    'product_ids' => 'Todos os produtos do combo precisam ter preço ativo cadastrado em product_price.',
                ]);
            }

            $qty = max(1, (int) ($data['product_qtys'][$productId] ?? 1));

            $combo->items()->create([
                'organization_id'    => $organizationId,
                'unit_id'            => $unitId,
                'item_type'          => 'product',
                'product_id'         => $productId,
                'beverage_id'        => null,
                'product_price_slug' => null,
                'quantity'           => $qty,
                'sort_order'         => $sortOrder,
            ]);

            $productReferencePrice = (float) $product->combo_product_price;

            $comparePrice += $productReferencePrice * $qty;
            $sortOrder    += 10;
        }

        foreach ($data['beverage_ids'] ?? [] as $beverageId) {
            $beverageId = (int) $beverageId;
            $beverage   = Beverage::query()
                ->tenant($organizationId, $unitId)
                ->where('active', true)
                ->find($beverageId);

            if (! $beverage) {
                continue;
            }

            $qty = max(1, (int) ($data['beverage_qtys'][$beverageId] ?? 1));

            $combo->items()->create([
                'organization_id'    => $organizationId,
                'unit_id'            => $unitId,
                'item_type'          => 'beverage',
                'product_id'         => null,
                'beverage_id'        => $beverageId,
                'product_price_slug' => null,
                'quantity'           => $qty,
                'sort_order'         => $sortOrder,
            ]);

            $comparePrice += (float) $beverage->price * $qty;
            $sortOrder    += 10;
        }

        return $comparePrice;
    }

    /**
     * @return array{0: \Illuminate\Database\Eloquent\Collection, 1: \Illuminate\Database\Eloquent\Collection}
     */
    private function loadCatalog(TenantContext $tenantContext): array
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $products = Product::query()
            ->tenant($organizationId, $unitId)
            ->where('active', true)
            ->whereHas('sizes', static function ($query) use ($organizationId, $unitId): void {
                $query->tenant($organizationId, $unitId)->where('active', true);
            })
            ->withMin(['sizes as combo_product_price' => static function ($query) use ($organizationId, $unitId): void {
                $query->tenant($organizationId, $unitId)->where('active', true);
            }], 'price')
            ->orderBy('name')
            ->get();

        $beverages = Beverage::query()
            ->tenant($organizationId, $unitId)
            ->where('active', true)
            ->orderBy('brand')
            ->orderBy('name')
            ->get();

        return [$products, $beverages];
    }

    private function authorizeTenantCombo(PromotionCombo $combo, TenantContext $tenantContext): void
    {
        abort_unless(
            $combo->organization_id === $tenantContext->organizationId()
                && $combo->unit_id === $tenantContext->unitId(),
            404
        );
    }

    private function assertActiveComboLimit(TenantContext $tenantContext, ?PromotionCombo $currentCombo, bool $willBeActive): void
    {
        if (! $willBeActive) {
            return;
        }

        $organization = Organization::query()->findOrFail($tenantContext->organizationId());

        $activeCombosQuery = PromotionCombo::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true);

        if ($currentCombo) {
            $activeCombosQuery->whereKeyNot($currentCombo->id);
        }

        $activeCombosCount = (int) $activeCombosQuery->count();
        $allowedActiveCombos = $organization->getAllowedActiveCombos();

        if (! $organization->isTrialActive() && $activeCombosCount >= $allowedActiveCombos && $organization->canUnlockOneMoreComboSlot()) {
            $organization->unlockOneMoreComboSlot();
            $organization->refresh();
            $allowedActiveCombos = $organization->getAllowedActiveCombos();
        }

        if ($activeCombosCount >= $allowedActiveCombos) {
            throw ValidationException::withMessages([
                'active' => sprintf('Limite de combos ativos atingido para o plano atual (%d).', $allowedActiveCombos),
            ]);
        }
    }
}
