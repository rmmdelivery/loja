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

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, basename($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
