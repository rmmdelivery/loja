<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Beverage;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class BeverageImageController extends Controller
{
    public function __invoke(Beverage $beverage, TenantContext $tenantContext): Response
    {
        if (
            (int) $beverage->organization_id !== $tenantContext->organizationId()
            || (int) $beverage->unit_id !== $tenantContext->unitId()
        ) {
            abort(404);
        }

        $path = ltrim((string) $beverage->image_path, '/');

        if ($path === '') {
            abort(404);
        }

        if ($this->hasUsableR2Config() && Storage::disk('r2')->exists($path)) {
            $url = $this->resolveR2PublicUrl($path);

            return redirect($url, 301);
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function resolveR2PublicUrl(string $path): string
    {
        $configuredBaseUrl = trim((string) config('filesystems.disks.r2.url', ''));
        if ($configuredBaseUrl !== '') {
            return rtrim($configuredBaseUrl, '/') . '/' . ltrim($path, '/');
        }

        $endpoint = trim((string) config('filesystems.disks.r2.endpoint', ''));
        $bucket = trim((string) config('filesystems.disks.r2.bucket', ''));
        if ($endpoint !== '' && $bucket !== '') {
            return rtrim($endpoint, '/') . '/' . $bucket . '/' . ltrim($path, '/');
        }

        return ltrim($path, '/');
    }

    private function hasUsableR2Config(): bool
    {
        $configuredBaseUrl = trim((string) config('filesystems.disks.r2.url', ''));
        $endpoint = trim((string) config('filesystems.disks.r2.endpoint', ''));
        $bucket = trim((string) config('filesystems.disks.r2.bucket', ''));

        return $configuredBaseUrl !== '' || ($endpoint !== '' && $bucket !== '');
    }
}
