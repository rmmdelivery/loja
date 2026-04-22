<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductSize;
use App\Support\Tenancy\TenantContext;
use Illuminate\View\View;

class PizzaSizeLibraryController extends Controller
{
    public function index(TenantContext $tenantContext): View
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $sizes = ProductSize::query()
            ->select('product_sizes.*')
            ->join('products', 'products.id', '=', 'product_sizes.product_id')
            ->join('catalog_classes', 'catalog_classes.id', '=', 'products.catalog_class_id')
            ->where('products.organization_id', $organizationId)
            ->where('products.unit_id', $unitId)
            ->where('product_sizes.active', true)
            ->whereIn('catalog_classes.slug', ['pizza', 'pizzas'])
            ->orderBy('product_sizes.sort_order')
            ->orderBy('product_sizes.id')
            ->get()
            ->map(static function (ProductSize $size): array {
                return [
                    'name' => trim((string) $size->name),
                    'slice_count' => $size->slice_count === null ? '' : (string) $size->slice_count,
                    'diameter_cm' => $size->diameter_cm === null ? '' : number_format((float) $size->diameter_cm, 2, '.', ''),
                    'flavors_allowed' => $size->flavors_allowed === null ? '' : (string) $size->flavors_allowed,
                    'price' => number_format((float) $size->price, 2, '.', ''),
                ];
            })
            ->filter(static function (array $size): bool {
                return $size['name'] !== '' && $size['price'] !== '';
            })
            ->groupBy(static function (array $size): string {
                return implode('|', [
                    mb_strtolower($size['name']),
                    $size['slice_count'],
                    $size['diameter_cm'],
                    $size['flavors_allowed'],
                    $size['price'],
                ]);
            })
            ->map(static function ($group): array {
                $first = $group->first();

                return [
                    ...$first,
                    'usage_count' => $group->count(),
                ];
            })
            ->values();

        return view('adm.produtos.pizza-sizes.index', [
            'sizes' => $sizes,
        ]);
    }
}
