<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Services\MercadoPagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SaasOrganizationController extends Controller
{
    public function __construct(private readonly MercadoPagoService $mercadoPagoService)
    {
    }

    public function index()
    {
        $organizations = Organization::query()
            ->withCount([
                'units as branches_count' => fn ($query) => $query->where('is_headquarters', false),
                'units',
            ])
            ->orderBy('name')
            ->get();

        return view('admin.saas.organizations.index', [
            'organizations' => $organizations,
            'defaultCommission' => $this->mercadoPagoService->getDefaultPlatformCommissionPercentage(),
        ]);
    }

    public function updateDefaultCommission(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        PlatformSetting::setValue(
            'mercado_pago.default_platform_commission_percentage',
            number_format((float) $validated['default_commission_percentage'], 2, '.', '')
        );

        return redirect()
            ->route('admin.saas.organizations.index')
            ->with('success', 'Comissao padrao do SaaS atualizada.');
    }

    public function updateOrganizationCommission(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'organization_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $organization->update([
            'saas_commission_percentage' => $validated['organization_commission_percentage'] !== null
                ? round((float) $validated['organization_commission_percentage'], 2)
                : null,
        ]);

        return redirect()
            ->route('admin.saas.organizations.index')
            ->with('success', 'Comissao da organizacao atualizada com sucesso.');
    }
}