<?php

namespace App\Services;

use App\Models\Product;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminProductService
{
    /**
     * @param array{q?: ?string, active?: ?string, stock?: ?string} $filters
     */
    public function list(array $filters, int $organizationId, int $unitId): LengthAwarePaginator
    {
        $q = (string) ($filters['q'] ?? '');
        $active = $filters['active'] ?? null;
        $stock = $filters['stock'] ?? null;

        return Product::query()
            ->tenant($organizationId, $unitId)
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($where) use ($q): void {
                    $where->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->when($active !== null && $active !== '', function ($query) use ($active): void {
                $query->where('active', $active === '1' ? 1 : 0);
            })
            ->when($stock === 'in', fn ($query) => $query->where('stock', '>', 0))
            ->when($stock === 'out', function ($query): void {
                $query->where(function ($where): void {
                    $where->whereNull('stock')->orWhere('stock', '<=', 0);
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data, ?UploadedFile $image, int $organizationId, int $unitId): Product
    {
        $data['active'] = (bool) ($data['active'] ?? false);
        $data['slug'] = Str::slug((string) $data['name']) . '-' . Str::random(5);
        $data['organization_id'] = $organizationId;
        $data['unit_id'] = $unitId;
        $data['image_url'] = $this->normalizeImageUrl($data['image_url'] ?? null);

        if ($image) {
            $data['image_path'] = $image->store('products', 'public');
        }

        return Product::create($data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(Product $product, array $data, ?UploadedFile $image, int $organizationId, int $unitId): void
    {
        if ((int) $product->organization_id !== $organizationId || (int) $product->unit_id !== $unitId) {
            throw new DomainException('Produto fora da unidade atual.');
        }

        unset($data['organization_id'], $data['unit_id']);

        if (array_key_exists('active', $data)) {
            $data['active'] = (bool) $data['active'];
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

            $data['image_path'] = $image->store('products', 'public');
        }

        $product->update($data);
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
