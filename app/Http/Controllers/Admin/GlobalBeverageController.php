<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessResponsiveImageVariantsJob;
use App\Models\Beverage;
use App\Models\GlobalBeverage;
use App\Services\ImageUploadService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class GlobalBeverageController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService
    ) {}

    public function index(Request $request): View
    {
        $q = $request->string('q')->toString();
        $brand = $request->string('brand')->toString();

        $brands = GlobalBeverage::query()
            ->select('brand')
            ->where('active', true)
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        $items = GlobalBeverage::query()
            ->where('active', true)
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($where) use ($q): void {
                    $where->where('brand', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%")
                        ->orWhere('barcode', 'like', "%{$q}%");
                });
            })
            ->when($brand !== '', function ($query) use ($brand): void {
                $query->where('brand', $brand);
            })
            ->orderBy('brand')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('adm.catalogo_global.bebidas.index', [
            'items' => $items,
            'q' => $q,
            'brands' => $brands,
            'brand' => $brand,
        ]);
    }

    public function create(): View
    {
        return view('adm.catalogo_global.bebidas.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barcode' => ['nullable', 'string', 'max:64', 'unique:global_beverages,barcode'],
            'brand' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'volume_ml' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'package_type' => ['nullable', 'string', 'in:lata,garrafa,long_neck,pet,vidro,outro'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'active' => ['nullable', 'boolean'],
        ]);

        $barcode = preg_replace('/\D+/', '', (string) ($data['barcode'] ?? ''));
        $data['barcode'] = $barcode !== '' ? $barcode : null;
        $data['active'] = (bool) ($data['active'] ?? true);
        unset($data['image']);

        /** @var UploadedFile|null $image */
        $image = $request->file('image');

        if ($image) {
            $data['image_path'] = $this->imageUploadService->storeOriginalUpload(
                $image,
                'r2',
                'global/beverages',
                (string) $data['name']
            );
        }

        $globalBeverage = GlobalBeverage::query()->create($data);

        if (! empty($data['image_path'])) {
            ProcessResponsiveImageVariantsJob::forModel(
                'r2',
                (string) $data['image_path'],
                'r2',
                GlobalBeverage::class,
                $globalBeverage->getKey()
            )->dispatch();
        }

        return redirect()
            ->route('adm.catalogo-global.bebidas.index')
            ->with('success', 'Bebida adicionada ao catálogo global com sucesso.');
    }

    public function import(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $data = $request->validate([
            'beverage_ids' => ['required', 'array', 'min:1'],
            'beverage_ids.*' => ['required', 'integer', 'exists:global_beverages,id'],
        ]);

        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $beverages = GlobalBeverage::query()
            ->whereIn('id', $data['beverage_ids'])
            ->where('active', true)
            ->get();

        $imported = 0;
        $skipped = 0;

        foreach ($beverages as $beverage) {
            $exists = Beverage::query()
                ->tenant($organizationId, $unitId)
                ->where('global_beverage_id', $beverage->id)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            Beverage::create([
                'organization_id' => $organizationId,
                'unit_id' => $unitId,
                'global_beverage_id' => $beverage->id,
                'brand' => $beverage->brand,
                'name' => $beverage->name,
                'description' => $this->buildDescription($beverage),
                'price' => 0,
                'cost_price' => 0,
                'active' => false,
                'sku' => null,
                'volume_ml' => $beverage->volume_ml,
                'package_type' => $beverage->package_type,
                'image_url' => $beverage->image_url,
                'image_path' => $beverage->image_path,
            ]);

            $imported++;
        }

        return redirect()
            ->route('adm.bebidas.index')
            ->with('success', "{$imported} bebida(s) importada(s). {$skipped} já existia(m) no catálogo próprio.");
    }

    private function buildDescription(GlobalBeverage $beverage): string
    {
        $parts = array_filter([
            'Origem: Catálogo global de bebidas',
            $beverage->brand ? 'Marca: ' . $beverage->brand : null,
            $beverage->volume_ml ? 'Volume: ' . $beverage->volume_ml . ' ml' : null,
            $beverage->package_type ? 'Tipo: ' . $beverage->package_type : null,
            $beverage->barcode ? 'Código: ' . $beverage->barcode : null,
        ]);

        return implode(PHP_EOL, $parts);
    }
}
