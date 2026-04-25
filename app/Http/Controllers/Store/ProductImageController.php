<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ProductImageController extends Controller
{
    public function __invoke(Product $product, TenantContext $tenantContext): Response
    {
        if (
            (int) $product->organization_id !== $tenantContext->organizationId()
            || (int) $product->unit_id !== $tenantContext->unitId()
        ) {
            abort(404);
        }

        $path = ltrim((string) $product->image_path, '/');

        if ($path === '') {
            abort(404);
        }

        if (Storage::disk('r2')->exists($path)) {
            $url = rtrim((string) config('filesystems.disks.r2.url', ''), '/') . '/' . ltrim($path, '/');

            return redirect($url, 301);
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
