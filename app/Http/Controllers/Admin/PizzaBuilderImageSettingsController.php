<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessResponsiveImageVariantsJob;
use App\Models\PlatformSetting;
use App\Services\ImageUploadService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PizzaBuilderImageSettingsController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService
    ) {}

    public function index(TenantContext $tenantContext)
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $storedImages = [
            'plate' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'plate'), '/images/prato.png'),
            'half' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'half'), '/images/meia.png'),
            'one_third' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'one_third'), '/images/um-terco.png'),
            'two_thirds' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'two_thirds'), '/images/dois-terco.png'),
            'full' => (string) PlatformSetting::getValue($this->key($organizationId, $unitId, 'full'), '/images/inteira.png'),
        ];

        return view('adm.pizza-builder.images', [
            'images' => collect($storedImages)
                ->map(fn(string $path): array => [
                    'path' => $path,
                    'url' => $this->publicUrl($path),
                ])
                ->all(),
        ]);
    }

    public function update(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $request->validate([
            'plate' => ['nullable', 'image', 'max:5120'],
            'half' => ['nullable', 'image', 'max:5120'],
            'one_third' => ['nullable', 'image', 'max:5120'],
            'two_thirds' => ['nullable', 'image', 'max:5120'],
            'full' => ['nullable', 'image', 'max:5120'],
        ]);

        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        foreach (['plate', 'half', 'one_third', 'two_thirds', 'full'] as $state) {
            if (! $request->hasFile($state)) {
                continue;
            }

            $uploadedImage = $request->file($state);

            if (! $uploadedImage instanceof UploadedFile) {
                continue;
            }

            $key = $this->key($organizationId, $unitId, $state);
            $currentPath = (string) PlatformSetting::getValue($key, '');

            if ($this->isManagedUpload($currentPath)) {
                $this->imageUploadService->deleteImageSet('r2', $currentPath);
            }

            $stagedImagePath = $this->storeImage($uploadedImage, $organizationId, $unitId, $state);

            PlatformSetting::setValue(
                $key,
                $stagedImagePath
            );

            ProcessResponsiveImageVariantsJob::forSetting('r2', $stagedImagePath, 'r2', $key)->dispatch();
        }

        return redirect()
            ->route('adm.pizza-builder.images.index')
            ->with('status', 'Imagens do Pizza Builder atualizadas com sucesso.');
    }

    private function key(int $organizationId, int $unitId, string $state): string
    {
        return sprintf('pizza_builder.images.org_%d.unit_%d.%s', $organizationId, $unitId, $state);
    }

    private function storeImage(UploadedFile $image, int $organizationId, int $unitId, string $state): string
    {
        $safeState = Str::slug($state, '-');
        $directory = sprintf('organizations/%d/units/%d/pizza-builder', $organizationId, $unitId);

        return $this->imageUploadService->storeOriginalUpload(
            $image,
            'r2',
            $directory,
            $safeState !== '' ? $safeState : 'pizza-builder'
        );
    }

    private function publicUrl(string $path): string
    {
        if ($path === '') {
            return '';
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return rtrim((string) config('filesystems.disks.r2.url', ''), '/') . '/' . ltrim($path, '/');
    }

    private function isManagedUpload(string $path): bool
    {
        return $path !== '' && ! Str::startsWith($path, ['http://', 'https://', '/']);
    }
}
