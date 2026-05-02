<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\PlatformSetting;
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
    ) {}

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

        $serviceHours = $this->resolveServiceHours($organizationId, $unitId);

        return view('adm.delivery-settings.index', [
            'storeAddress' => $storeAddress,
            'zones' => $zones,
            'serviceHours' => $serviceHours,
        ]);
    }

    public function updateServiceHours(Request $request): RedirectResponse
    {
        $tenantContext = $this->tenantContext();

        $validated = $request->validate([
            'service_hours' => ['required', 'array'],
            'service_hours.*.enabled' => ['nullable', 'boolean'],
            'service_hours.*.start' => ['required', 'date_format:H:i'],
            'service_hours.*.end' => ['required', 'date_format:H:i'],
        ]);

        $defaults = $this->defaultServiceHours();
        $sanitized = [];

        foreach ($defaults as $day => $defaultDay) {
            $inputDay = $validated['service_hours'][$day] ?? [];
            $sanitized[$day] = [
                'enabled' => (bool) ($inputDay['enabled'] ?? false),
                'start' => (string) ($inputDay['start'] ?? $defaultDay['start']),
                'end' => (string) ($inputDay['end'] ?? $defaultDay['end']),
            ];
        }

        PlatformSetting::setValue(
            $this->serviceHoursKey($tenantContext->organizationId(), $tenantContext->unitId()),
            json_encode($sanitized, JSON_UNESCAPED_UNICODE)
        );

        return back()->with('success', 'Controle de atendimento atualizado com sucesso.');
    }

    public function updateServiceHourDay(Request $request, string $day): RedirectResponse
    {
        $tenantContext = $this->tenantContext();
        $defaults = $this->defaultServiceHours();

        abort_unless(array_key_exists($day, $defaults), 404);

        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
        ]);

        $serviceHours = $this->resolveServiceHours($tenantContext->organizationId(), $tenantContext->unitId());
        $serviceHours[$day] = [
            'enabled' => (bool) ($validated['enabled'] ?? false),
            'start' => (string) $validated['start'],
            'end' => (string) $validated['end'],
        ];

        PlatformSetting::setValue(
            $this->serviceHoursKey($tenantContext->organizationId(), $tenantContext->unitId()),
            json_encode($serviceHours, JSON_UNESCAPED_UNICODE)
        );

        return back()->with('success', 'Horario de atendimento atualizado para ' . ucfirst($day) . '.');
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
                'estado' => strtoupper((string) $validated['estado']),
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
        ]);

        $nextOrdem = (DeliveryZone::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->max('ordem') ?? 0) + 1;

        DeliveryZone::query()->create([
            'organization_id' => $tenantContext->organizationId(),
            'unit_id' => $tenantContext->unitId(),
            'raio_km' => $validated['raio_km'],
            'valor' => $validated['valor'],
            'ordem' => $nextOrdem,
            'ativo' => true,
        ]);

        return back()->with('success', 'Faixa de entrega cadastrada com sucesso.');
    }

    public function updateZone(Request $request, DeliveryZone $deliveryZone): RedirectResponse
    {
        $this->assertTenantZone($deliveryZone);

        $validated = $request->validate([
            'raio_km' => ['required', 'numeric', 'gt:0'],
            'valor' => ['required', 'numeric', 'gte:0'],
        ]);

        $deliveryZone->update([
            'raio_km' => $validated['raio_km'],
            'valor' => $validated['valor'],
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

    private function resolveServiceHours(int $organizationId, int $unitId): array
    {
        $defaults = $this->defaultServiceHours();
        $raw = PlatformSetting::getValue($this->serviceHoursKey($organizationId, $unitId));

        if (! is_string($raw) || trim($raw) === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $resolved = [];
        foreach ($defaults as $day => $defaultDay) {
            $inputDay = is_array($decoded[$day] ?? null) ? $decoded[$day] : [];
            $resolved[$day] = [
                'enabled' => (bool) ($inputDay['enabled'] ?? $defaultDay['enabled']),
                'start' => (string) ($inputDay['start'] ?? $defaultDay['start']),
                'end' => (string) ($inputDay['end'] ?? $defaultDay['end']),
            ];
        }

        return $resolved;
    }

    private function serviceHoursKey(int $organizationId, int $unitId): string
    {
        return sprintf('tenant.%d.unit.%d.delivery.service_hours', $organizationId, $unitId);
    }

    private function defaultServiceHours(): array
    {
        return [
            'segunda' => ['enabled' => false, 'start' => '18:00', 'end' => '23:00'],
            'terca' => ['enabled' => false, 'start' => '18:00', 'end' => '23:00'],
            'quarta' => ['enabled' => false, 'start' => '18:00', 'end' => '23:00'],
            'quinta' => ['enabled' => false, 'start' => '18:00', 'end' => '23:00'],
            'sexta' => ['enabled' => false, 'start' => '18:00', 'end' => '23:00'],
            'sabado' => ['enabled' => false, 'start' => '18:00', 'end' => '23:00'],
            'domingo' => ['enabled' => false, 'start' => '18:00', 'end' => '23:00'],
        ];
    }
}
