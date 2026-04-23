<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PizzaBuilderImageSettingsController extends Controller
{
    public function index(TenantContext $tenantContext)
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        return view('adm.pizza-builder.images', [
            'images' => [
                'plate' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'plate'), '/images/prato.png'),
                'half' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'half'), '/images/meia.png'),
                'one_third' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'one_third'), '/images/um-terco.png'),
                'two_thirds' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'two_thirds'), '/images/dois-terco.png'),
                'full' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'full'), '/images/inteira.png'),
            ],
        ]);
    }

    public function update(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $validated = $request->validate([
            'plate' => ['required', 'string', 'max:2048'],
            'half' => ['required', 'string', 'max:2048'],
            'one_third' => ['required', 'string', 'max:2048'],
            'two_thirds' => ['required', 'string', 'max:2048'],
            'full' => ['required', 'string', 'max:2048'],
        ]);

        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        foreach ($validated as $state => $value) {
            PlatformSetting::setValue($this->key($organizationId, $unitId, $state), trim($value));
        }

        return redirect()
            ->route('adm.pizza-builder.images.index')
            ->with('status', 'Imagens do Pizza Builder atualizadas com sucesso.');
    }

    private function key(int $organizationId, int $unitId, string $state): string
    {
        return sprintf('pizza_builder.images.org_%d.unit_%d.%s', $organizationId, $unitId, $state);
    }
}
