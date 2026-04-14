<?php

namespace App\Services;

use App\Models\CatalogClass;
use App\Models\Product;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminProductService
{
    public function __construct()
    {
    }

    /**
     * @param array{q?: ?string, active?: ?string, class_slug?: ?string} $filters
     */
    public function list(array $filters, int $organizationId, int $unitId): LengthAwarePaginator
    {
        $q = (string) ($filters['q'] ?? '');
        $active = $filters['active'] ?? null;
        $classSlug = trim((string) ($filters['class_slug'] ?? ''));

        return Product::query()
            ->tenant($organizationId, $unitId)
            ->with('catalogClass')
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($where) use ($q): void {
                    $where->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->when($classSlug !== '', function ($query) use ($classSlug): void {
                $query->whereHas('catalogClass', function ($classQuery) use ($classSlug): void {
                    $classQuery->where('slug', $classSlug);
                });
            })
            ->when($active !== null && $active !== '', function ($query) use ($active): void {
                $query->where('active', $active === '1' ? 1 : 0);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, float> $sizes
     */
    public function create(array $data, ?UploadedFile $image, int $organizationId, int $unitId, array $sizes = []): Product
    {
        $data['active'] = (bool) ($data['active'] ?? false);
        $data['cost_price'] = $this->normalizeMoney($data['cost_price'] ?? 0);
        $data['slug'] = Str::slug((string) $data['name']) . '-' . Str::random(5);
        $data['organization_id'] = $organizationId;
        $data['unit_id'] = $unitId;
        $data['image_url'] = $this->normalizeImageUrl($data['image_url'] ?? null);

        if ($image) {
            $data['image_path'] = $this->storeProductImage($image, $organizationId, $unitId, (string) $data['name']);
        }

        return DB::transaction(function () use ($data, $sizes): Product {
            $product = Product::create($data);
            $this->syncSizes($product, $sizes);
            return $product;
        });
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, float> $sizes
     */
    public function update(Product $product, array $data, ?UploadedFile $image, int $organizationId, int $unitId, array $sizes = []): void
    {
        if ((int) $product->organization_id !== $organizationId || (int) $product->unit_id !== $unitId) {
            throw new DomainException('Produto fora da unidade atual.');
        }

        unset($data['organization_id'], $data['unit_id']);

        if (array_key_exists('active', $data)) {
            $data['active'] = (bool) $data['active'];
        }

        if (array_key_exists('cost_price', $data)) {
            $data['cost_price'] = $this->normalizeMoney($data['cost_price']);
        }

        if (isset($data['name'])) {
            $data['slug'] = $product->slug ?: Str::slug((string) $data['name']) . '-' . Str::random(5);
        }

        if (array_key_exists('image_url', $data)) {
            $data['image_url'] = $this->normalizeImageUrl($data['image_url']);
        }

        if ($image) {
            if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
                Storage::disk('public')->delete($product->image_path);
            }

            $productName = (string) ($data['name'] ?? $product->name);
            $data['image_path'] = $this->storeProductImage($image, $organizationId, $unitId, $productName);
        }

        DB::transaction(function () use ($product, $data, $sizes): void {
            $product->update($data);
            $freshProduct = $product->refresh();
            $this->syncSizes($freshProduct, $sizes);
        });
    }

    /**
     * @param array<string, float> $sizes
     */
    private function syncSizes(Product $product, array $sizes): void
    {
        if (!$this->isPizzaClass($product)) {
            $product->sizes()->delete();
            return;
        }

        $definitions = [
            'broto' => ['name' => 'Broto', 'sort_order' => 10],
            'normal' => ['name' => 'Normal', 'sort_order' => 20],
            'gigante' => ['name' => 'Gigante', 'sort_order' => 30],
        ];

        $product->sizes()->delete();

        foreach ($definitions as $code => $definition) {
            $price = $sizes[$code] ?? null;

            if ($price === null) {
                continue;
            }

            $product->sizes()->create([
                'name' => $definition['name'],
                'slug' => $code,
                'price' => $price,
                'active' => true,
                'sort_order' => $definition['sort_order'],
            ]);
        }
    }

    private function isPizzaClass(Product $product): bool
    {
        return $this->catalogClassSlug($product) === 'pizzas';
    }

    private function catalogClassSlug(Product $product): ?string
    {
        if (! $product->catalog_class_id) {
            return null;
        }

        if ($product->relationLoaded('catalogClass') && $product->catalogClass) {
            return $product->catalogClass->slug;
        }

        return CatalogClass::query()
            ->whereKey($product->catalog_class_id)
            ->value('slug');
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

    private function storeProductImage(UploadedFile $image, int $organizationId, int $unitId, string $productName): string
    {
        $safeName = Str::slug($productName);
        $extension = strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'bin');
        $directory = sprintf('organizations/%d/units/%d/products', $organizationId, $unitId);
        $fileName = sprintf('%s-%s.%s', $safeName !== '' ? $safeName : 'product', Str::uuid(), $extension);

        return $image->storeAs($directory, $fileName, 'public');
    }

    private function normalizeMoney(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return (float) $value;
    }

    public function delete(Product $product, int $organizationId, int $unitId): void
    {
        if ((int) $product->organization_id !== $organizationId || (int) $product->unit_id !== $unitId) {
            throw new DomainException('Produto fora da unidade atual.');
        }

        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();
    }
}
