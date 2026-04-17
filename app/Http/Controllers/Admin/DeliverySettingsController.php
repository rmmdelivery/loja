<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\StoreAddress;
use App\Services\GeocodingService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class DeliverySettingsController extends Controller
{
    public function __construct(
        private readonly GeocodingService $geocodingService,
    ) {
    }

    public function index()
    {
        $tenantContext = $this->tenantContext();
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $storeAddress = StoreAddress::query()
            ->tenant($organizationId, $unitId)
            ->first();

        $zones = DeliveryZone::query()
            ->tenant($organizationId, $unitId)
            ->orderBy('ordem')
            ->orderBy('raio_km')
            ->get();

        return view('adm.delivery-settings.index', [
            'storeAddress' => $storeAddress,
            'zones' => $zones,
        ]);
    }

    public function upsertStoreAddress(Request $request): RedirectResponse
    {
        $tenantContext = $this->tenantContext();

        $validated = $request->validate([
            'cep' => ['required', 'string', 'max:9'],
            'logradouro' => ['required', 'string', 'max:255'],
            'numero' => ['required', 'string', 'max:50'],
            'bairro' => ['required', 'string', 'max:120'],
            'cidade' => ['required', 'string', 'max:120'],
            'estado' => ['required', 'string', 'size:2'],
        ]);

        try {
            $coordinates = $this->geocodingService->geocode([
                'cep' => (string) $validated['cep'],
                'logradouro' => (string) $validated['logradouro'],
                'numero' => (string) $validated['numero'],
                'bairro' => (string) $validated['bairro'],
                'cidade' => (string) $validated['cidade'],
                'estado' => (string) $validated['estado'],
            ]);
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'store_address' => $exception->getMessage(),
            ])->withInput();
        }

        StoreAddress::query()->updateOrCreate(
            [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
            ],
            [
                'cep' => preg_replace('/(\d{5})(\d{3})/', '$1-$2', preg_replace('/\D+/', '', (string) $validated['cep']) ?? ''),
                'logradouro' => $validated['logradouro'],
                'numero' => $validated['numero'],
                'bairro' => $validated['bairro'],
                'cidade' => $validated['cidade'],
                'latitude' => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
            ]
        );

        return back()->with('success', 'Endereço da loja salvo com sucesso.');
    }

    public function storeZone(Request $request): RedirectResponse
    {
        $tenantContext = $this->tenantContext();

        $validated = $request->validate([
            'raio_km' => ['required', 'numeric', 'gt:0'],
            'valor' => ['required', 'numeric', 'gte:0'],
            'ordem' => ['required', 'integer', 'min:1'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        DeliveryZone::query()->create([
            'organization_id' => $tenantContext->organizationId(),
            'unit_id' => $tenantContext->unitId(),
            'raio_km' => $validated['raio_km'],
            'valor' => $validated['valor'],
            'ordem' => $validated['ordem'],
            'ativo' => (bool) ($validated['ativo'] ?? false),
        ]);

        return back()->with('success', 'Faixa de entrega cadastrada com sucesso.');
    }

    public function updateZone(Request $request, DeliveryZone $deliveryZone): RedirectResponse
    {
        $this->assertTenantZone($deliveryZone);

        $validated = $request->validate([
            'raio_km' => ['required', 'numeric', 'gt:0'],
            'valor' => ['required', 'numeric', 'gte:0'],
            'ordem' => ['required', 'integer', 'min:1'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        $deliveryZone->update([
            'raio_km' => $validated['raio_km'],
            'valor' => $validated['valor'],
            'ordem' => $validated['ordem'],
            'ativo' => (bool) ($validated['ativo'] ?? false),
        ]);

        return back()->with('success', 'Faixa de entrega atualizada.');
    }

    public function destroyZone(DeliveryZone $deliveryZone): RedirectResponse
    {
        $this->assertTenantZone($deliveryZone);
        $deliveryZone->delete();

        return back()->with('success', 'Faixa de entrega removida.');
    }

    private function assertTenantZone(DeliveryZone $deliveryZone): void
    {
        $tenantContext = $this->tenantContext();

        abort_unless(
            $deliveryZone->organization_id === $tenantContext->organizationId()
                && $deliveryZone->unit_id === $tenantContext->unitId(),
            404
        );
    }

    private function tenantContext(): TenantContext
    {
        $tenantContext = app(TenantContext::class);

        abort_unless($tenantContext->isResolved(), 404, 'Tenant nao resolvido.');

        return $tenantContext;
    }
}