<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessResponsiveImageVariantsJob;
use App\Models\Beverage;
use App\Services\ImageUploadService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BeverageController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService
    ) {}

    public function index(Request $request, TenantContext $tenantContext): View
    {
        $q = $request->string('q')->toString();
        $active = $request->input('active');

        $beverages = Beverage::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($where) use ($q): void {
                    $where->where('brand', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->when($active !== null && $active !== '', function ($query) use ($active): void {
                $query->where('active', $active === '1' ? 1 : 0);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('adm.bebidas.index', compact('beverages', 'q', 'active'));
    }

    public function create(): View
    {
        return view('adm.bebidas.create');
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $data = $request->validate([
            'brand' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('beverages', 'sku')
                    ->where(fn($query) => $query
                        ->where('organization_id', $tenantContext->organizationId())
                        ->where('unit_id', $tenantContext->unitId())),
            ],
            'volume_ml' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'package_type' => ['nullable', 'string', 'in:lata,garrafa,long_neck,pet,vidro,outro'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $data['organization_id'] = $tenantContext->organizationId();
        $data['unit_id'] = $tenantContext->unitId();
        $data['active'] = (bool) ($data['active'] ?? false);
        $data['cost_price'] = $this->normalizeMoney($data['cost_price'] ?? 0);
        $data['image_url'] = $this->normalizeImageUrl($data['image_url'] ?? null);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeBeverageImage(
                $request->file('image'),
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
                (string) $data['name']
            );
        }

        try {
            $beverage = Beverage::create($data);

            if (! empty($data['image_path'])) {
                dispatch(ProcessResponsiveImageVariantsJob::forModel(
                    'r2',
                    (string) $data['image_path'],
                    'r2',
                    Beverage::class,
                    $beverage->getKey()
                ));
            }

            return redirect()
                ->route('adm.bebidas.index')
                ->with('success', 'Bebida criada com sucesso!');
        } catch (\Throwable $e) {
            Log::error('Erro ao criar bebida', ['error' => $e->getMessage()]);

            return back()
                ->with('error', 'Não foi possível criar a bebida. Tente novamente.')
                ->withInput();
        }
    }

    public function edit(Beverage $bebida, TenantContext $tenantContext): View
    {
        if (
            (int) $bebida->organization_id !== $tenantContext->organizationId() ||
            (int) $bebida->unit_id !== $tenantContext->unitId()
        ) {
            abort(403, 'Acesso negado.');
        }

        return view('adm.bebidas.edit', compact('bebida'));
    }

    public function update(Request $request, Beverage $bebida, TenantContext $tenantContext): RedirectResponse
    {
        if (
            (int) $bebida->organization_id !== $tenantContext->organizationId() ||
            (int) $bebida->unit_id !== $tenantContext->unitId()
        ) {
            abort(403, 'Acesso negado.');
        }

        $data = $request->validate([
            'brand' => ['sometimes', 'required', 'string', 'max:120'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('beverages', 'sku')
                    ->where(fn($query) => $query
                        ->where('organization_id', $tenantContext->organizationId())
                        ->where('unit_id', $tenantContext->unitId()))
                    ->ignore($bebida->id),
            ],
            'volume_ml' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'package_type' => ['nullable', 'string', 'in:lata,garrafa,long_neck,pet,vidro,outro'],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url'],
            'active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('cost_price', $data)) {
            $data['cost_price'] = $this->normalizeMoney($data['cost_price']);
        }

        if (array_key_exists('image_url', $data)) {
            $data['image_url'] = $this->normalizeImageUrl($data['image_url']);
        }

        if ($request->hasFile('image')) {
            if ($bebida->image_path) {
                $this->imageUploadService->deleteImageSet('r2', $bebida->image_path);
            }

            $data['image_path'] = $this->storeBeverageImage(
                $request->file('image'),
                $tenantContext->organizationId(),
                $tenantContext->unitId(),
                (string) ($data['name'] ?? $bebida->name)
            );
        }

        try {
            $bebida->update($data);

            if (! empty($data['image_path'])) {
                dispatch(ProcessResponsiveImageVariantsJob::forModel(
                    'r2',
                    (string) $data['image_path'],
                    'r2',
                    Beverage::class,
                    $bebida->getKey()
                ));
            }

            return redirect()
                ->route('adm.bebidas.edit', $bebida)
                ->with('success', 'Bebida atualizada com sucesso!');
        } catch (\Throwable $e) {
            Log::error('Erro ao atualizar bebida', ['beverage_id' => $bebida->id, 'error' => $e->getMessage()]);

            return back()
                ->with('error', 'Não foi possível atualizar a bebida. Tente novamente.')
                ->withInput();
        }
    }

    public function destroy(Beverage $bebida, TenantContext $tenantContext): RedirectResponse
    {
        if (
            (int) $bebida->organization_id !== $tenantContext->organizationId() ||
            (int) $bebida->unit_id !== $tenantContext->unitId()
        ) {
            abort(403, 'Acesso negado.');
        }

        try {
            if ($bebida->image_path) {
                $this->imageUploadService->deleteImageSet('r2', $bebida->image_path);
            }

            $bebida->delete();

            return redirect()
                ->route('adm.bebidas.index')
                ->with('success', 'Bebida removida com sucesso.');
        } catch (\Throwable $e) {
            Log::error('Erro ao remover bebida', ['beverage_id' => $bebida->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Não foi possível remover a bebida.');
        }
    }

    private function normalizeImageUrl(mixed $imageUrl): ?string
    {
        $value = trim((string) ($imageUrl ?? ''));
        if ($value === '') {
            return null;
        }

        if (str_starts_with(strtolower($value), 'www.')) {
            $value = 'https://' . $value;
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    private function storeBeverageImage(\Illuminate\Http\UploadedFile $image, int $organizationId, int $unitId, string $beverageName): string
    {
        $safeName = Str::slug($beverageName);
        $directory = sprintf('organizations/%d/units/%d/beverages', $organizationId, $unitId);

        return $this->imageUploadService->storeOriginalUpload(
            $image,
            'r2',
            $directory,
            $safeName !== '' ? $safeName : 'beverage'
        );
    }

    private function normalizeMoney(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return (float) $value;
    }
}
