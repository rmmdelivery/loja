<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PizzaSizeTemplate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PizzaSizeLibraryController extends Controller
{
    public function index(TenantContext $tenantContext): View
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $sizes = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static function (PizzaSizeTemplate $size): array {
                return [
                    'id' => (int) $size->id,
                    'name' => trim((string) $size->name),
                    'slice_count' => $size->slice_count === null ? '' : (string) $size->slice_count,
                    'diameter_cm' => $size->diameter_cm === null ? '' : number_format((float) $size->diameter_cm, 2, '.', ''),
                    'flavors_allowed' => $size->flavors_allowed === null ? '' : (string) $size->flavors_allowed,
                ];
            })
            ->values();

        return view('adm.produtos.pizza-sizes.index', [
            'sizes' => $sizes,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $payload = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slice_count' => ['required', 'integer', 'min:1', 'max:99'],
            'diameter_cm' => ['required', 'numeric', 'min:1', 'max:999.99'],
            'flavors_allowed' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $normalizedName = trim((string) $payload['name']);
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $alreadyExists = PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->where('active', true)
            ->where('name', $normalizedName)
            ->where('slice_count', (int) $payload['slice_count'])
            ->where('diameter_cm', (float) $payload['diameter_cm'])
            ->where('flavors_allowed', (int) $payload['flavors_allowed'])
            ->exists();

        if ($alreadyExists) {
            return back()
                ->withErrors(['name' => 'Este tamanho ja esta cadastrado para esta unidade.'])
                ->withInput();
        }

        $nextSortOrder = ((int) PizzaSizeTemplate::query()
            ->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)
            ->max('sort_order')) + 10;

        PizzaSizeTemplate::query()->create([
            'organization_id' => $organizationId,
            'unit_id' => $unitId,
            'name' => $normalizedName,
            'slice_count' => (int) $payload['slice_count'],
            'diameter_cm' => (float) $payload['diameter_cm'],
            'flavors_allowed' => (int) $payload['flavors_allowed'],
            'sort_order' => $nextSortOrder,
            'active' => true,
        ]);

        return redirect()
            ->route('adm.produtos.pizza-sizes.index')
            ->with('success', 'Tamanho global salvo com sucesso.');
    }
}
