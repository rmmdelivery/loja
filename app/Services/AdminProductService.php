<?php

namespace App\Services;

use App\Jobs\ProcessResponsiveImageVariantsJob;
use App\Models\CatalogClass;
use App\Models\CatalogSubclass;
use App\Models\Product;
use App\Models\ProductAdditional;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminProductService
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService,
        private readonly SkuGeneratorService $skuGeneratorService,
    ) {}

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
     * @param array<int, array{name:string,slice_count:?int,diameter_cm:?float,flavors_allowed:?int,price:?float}> $sizes
     * @param array<string, mixed> $extras
     * @param array<int, int|string> $extraCatalogSubclassIds
     */
    public function create(
        array $data,
        ?UploadedFile $image,
        int $organizationId,
        int $unitId,
        array $sizes = [],
        array $extras = [],
        array $extraCatalogSubclassIds = []
    ): Product {
        $data['active'] = (bool) ($data['active'] ?? false);
        $data['cost_price'] = $this->normalizeMoney($data['cost_price'] ?? 0);
        $data['slug'] = Str::slug((string) $data['name']) . '-' . Str::random(5);
        $data['organization_id'] = $organizationId;
        $data['unit_id'] = $unitId;
        $data['image_url'] = $this->normalizeImageUrl($data['image_url'] ?? null);
        $data['sku'] = $this->skuGeneratorService->generateNextSku($organizationId, $unitId);
        $stagedImagePath = null;

        $this->applyImageSelection($data, $image, null, $organizationId, $unitId, (string) $data['name']);
        if ($image !== null && ! empty($data['image_path'])) {
            $stagedImagePath = (string) $data['image_path'];
        }

        return DB::transaction(function () use ($data, $sizes, $extras, $extraCatalogSubclassIds, $organizationId, $unitId, $stagedImagePath): Product {
            $product = Product::create($data);
            $this->syncSizes($product, $sizes);
            $this->syncAdditionals($extras, $extraCatalogSubclassIds, $organizationId, $unitId);

            if ($stagedImagePath !== null) {
                DB::afterCommit(function () use ($product, $stagedImagePath): void {
                    dispatch(ProcessResponsiveImageVariantsJob::forModel(
                        'local',
                        $stagedImagePath,
                        'r2',
                        Product::class,
                        $product->getKey()
                    ));
                });
            }

            return $product;
        });
    }

    /**
     * @param array<string, mixed> $extras
     * @param array<int, int|string> $extraCatalogSubclassIds
     */
    public function storeAdditionals(array $extras, array $extraCatalogSubclassIds, int $organizationId, int $unitId): void
    {
        DB::transaction(function () use ($extras, $extraCatalogSubclassIds, $organizationId, $unitId): void {
            $this->syncAdditionals($extras, $extraCatalogSubclassIds, $organizationId, $unitId);
        });
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array{name:string,slice_count:?int,diameter_cm:?float,flavors_allowed:?int,price:?float}> $sizes
     */
    public function update(Product $product, array $data, ?UploadedFile $image, int $organizationId, int $unitId, array $sizes = []): void
    {
        if ((int) $product->organization_id !== $organizationId || (int) $product->unit_id !== $unitId) {
            throw new DomainException('Produto fora da unidade atual.');
        }

        // SKU não pode ser alterado
        unset($data['organization_id'], $data['unit_id'], $data['sku']);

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

        $productName = (string) ($data['name'] ?? $product->name);
        $previousImagePath = (string) ($product->image_path ?? '');
        $this->applyImageSelection($data, $image, $product, $organizationId, $unitId, $productName);
        $stagedImagePath = $image !== null && ! empty($data['image_path']) && (string) $data['image_path'] !== $previousImagePath
            ? (string) $data['image_path']
            : null;

        DB::transaction(function () use ($product, $data, $sizes, $stagedImagePath): void {
            $product->update($data);
            $freshProduct = $product->refresh();
            $this->syncSizes($freshProduct, $sizes);

            if ($stagedImagePath !== null) {
                DB::afterCommit(function () use ($product, $stagedImagePath): void {
                    dispatch(ProcessResponsiveImageVariantsJob::forModel(
                        'local',
                        $stagedImagePath,
                        'r2',
                        Product::class,
                        $product->getKey()
                    ));
                });
            }
        });
    }

    /**
     * @param array<int, array{name:string,slice_count:?int,diameter_cm:?float,flavors_allowed:?int,price:?float}> $sizes
     */
    private function syncSizes(Product $product, array $sizes): void
    {
        if (!$this->isSizeManagedClass($product)) {
            $product->sizes()->delete();
            return;
        }

        $product->sizes()->delete();

        $usedSlugs = [];

        foreach (array_values($sizes) as $index => $size) {
            $name = trim((string) ($size['name'] ?? ''));
            $price = $size['price'] ?? null;

            if ($name === '' || $price === null) {
                continue;
            }

            $slug = $this->uniqueSizeSlug($name, $usedSlugs, $index + 1);

            $product->sizes()->create([
                'organization_id' => $product->organization_id,
                'unit_id' => $product->unit_id,
                'name' => $name,
                'type' => $size['type'] ?? null,
                'slug' => $slug,
                'slice_count' => $size['slice_count'] ?? null,
                'diameter_cm' => $size['diameter_cm'] ?? null,
                'flavors_allowed' => $size['flavors_allowed'] ?? null,
                'price' => $price,
                'active' => true,
                'sort_order' => ($index + 1) * 10,
            ]);
        }
    }

    private function isSizeManagedClass(Product $product): bool
    {
        $slug = $this->catalogClassSlug($product);

        return $slug !== null && $slug !== 'bebidas';
    }

    /**
     * @param array<int, string> $usedSlugs
     */
    private function uniqueSizeSlug(string $name, array &$usedSlugs, int $sequence): string
    {
        $baseSlug = Str::slug($name);
        $candidate = $baseSlug !== '' ? $baseSlug : 'tamanho-' . $sequence;
        $suffix = 2;

        while (in_array($candidate, $usedSlugs, true)) {
            $candidate = ($baseSlug !== '' ? $baseSlug : 'tamanho-' . $sequence) . '-' . $suffix;
            $suffix++;
        }

        $usedSlugs[] = $candidate;

        return $candidate;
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

    /**
     * @param array<string, mixed> $data
     */
    private function applyImageSelection(
        array &$data,
        ?UploadedFile $image,
        ?Product $currentProduct,
        int $organizationId,
        int $unitId,
        string $productName
    ): void {
        $currentSource = $this->currentImageSource($currentProduct);
        $selectedSource = $this->resolveImageSource(
            $data['image_source'] ?? null,
            $image,
            $data['image_url'] ?? null,
            $currentSource
        );

        unset($data['image_source']);

        if ($selectedSource === 'url') {
            if ($currentProduct?->image_path) {
                $this->imageUploadService->deleteImageSet('r2', $currentProduct->image_path);
            }

            $data['image_path'] = null;
            return;
        }

        if ($selectedSource === 'upload') {
            if ($image) {
                if ($currentProduct?->image_path) {
                    $this->imageUploadService->deleteImageSet('r2', $currentProduct->image_path);
                }

                $data['image_path'] = $this->storeProductImage($image, $organizationId, $unitId, $productName);
            } elseif ($currentProduct?->image_path) {
                $data['image_path'] = $currentProduct->image_path;
            }

            $data['image_url'] = null;
            return;
        }

        if ($image) {
            $data['image_path'] = $this->storeProductImage($image, $organizationId, $unitId, $productName);
            $data['image_url'] = null;
        }
    }

    private function currentImageSource(?Product $product): string
    {
        if ($product?->image_path) {
            return 'upload';
        }

        if (trim((string) ($product?->image_url ?? '')) !== '') {
            return 'url';
        }

        return 'none';
    }

    private function resolveImageSource(mixed $submittedSource, ?UploadedFile $image, mixed $imageUrl, string $fallback): string
    {
        $source = in_array($submittedSource, ['upload', 'url', 'none'], true)
            ? (string) $submittedSource
            : $fallback;

        $normalizedUrl = $this->normalizeImageUrl($imageUrl);

        if ($source === 'upload' && $image !== null) {
            return 'upload';
        }

        if ($source === 'url' && $normalizedUrl !== null) {
            return 'url';
        }

        if ($image !== null) {
            return 'upload';
        }

        if ($normalizedUrl !== null) {
            return 'url';
        }

        return $fallback;
    }

    private function storeProductImage(UploadedFile $image, int $organizationId, int $unitId, string $productName): string
    {
        $safeName = Str::slug($productName);
        $directory = sprintf('organizations/%d/units/%d/products', $organizationId, $unitId);

        return $this->imageUploadService->storeOriginalUpload(
            $image,
            'local',
            $directory,
            $safeName !== '' ? $safeName : 'product'
        );
    }

    private function normalizeMoney(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return (float) $value;
    }

    /**
     * @param array<string, mixed> $extras
     * @param array<int, int|string> $submittedCatalogTargetIds
     */
    private function syncAdditionals(array $extras, array $submittedCatalogTargetIds, int $organizationId, int $unitId): void
    {
        $catalogTargetIds = collect($submittedCatalogTargetIds)
            ->map(static fn($value): int => (int) $value)
            ->filter(static fn(int $value): bool => $value > 0)
            ->unique()
            ->values();

        if ($catalogTargetIds->isEmpty()) {
            return;
        }

        $validSubclasses = CatalogSubclass::query()
            ->tenant($organizationId, $unitId)
            ->whereIn('id', $catalogTargetIds)
            ->get(['id', 'catalog_class_id']);

        $targets = $validSubclasses
            ->map(static fn(CatalogSubclass $subclass): array => [
                'lookup_id' => (int) $subclass->id,
                'catalog_class_id' => (int) $subclass->catalog_class_id,
                'catalog_subclass_id' => (int) $subclass->id,
            ])
            ->keyBy('lookup_id');

        $missingClassIds = $catalogTargetIds
            ->reject(static fn(int $targetId): bool => $targets->has($targetId))
            ->values();

        if ($missingClassIds->isNotEmpty()) {
            $validClasses = CatalogClass::query()
                ->tenant($organizationId, $unitId)
                ->whereIn('id', $missingClassIds)
                ->get(['id']);

            foreach ($validClasses as $catalogClass) {
                $targets->put((int) $catalogClass->id, [
                    'lookup_id' => (int) $catalogClass->id,
                    'catalog_class_id' => (int) $catalogClass->id,
                    'catalog_subclass_id' => null,
                ]);
            }
        }

        foreach ($targets->sortKeys() as $target) {
            $lookupId = (int) $target['lookup_id'];
            $catalogClassId = (int) $target['catalog_class_id'];
            $catalogSubclassId = $target['catalog_subclass_id'];
            $rows = $this->normalizeAdditionalRows($extras[(string) $lookupId] ?? $extras[$lookupId] ?? []);

            $existingQuery = ProductAdditional::query()
                ->tenant($organizationId, $unitId)
                ->where('catalog_class_id', $catalogClassId);

            if ($catalogSubclassId === null) {
                $existingQuery->whereNull('catalog_subclass_id');
            } else {
                $existingQuery->where('catalog_subclass_id', $catalogSubclassId);
            }

            $existingQuery->delete();

            foreach ($rows as $index => $row) {
                ProductAdditional::create([
                    'organization_id' => $organizationId,
                    'unit_id' => $unitId,
                    'catalog_class_id' => $catalogClassId,
                    'catalog_subclass_id' => $catalogSubclassId,
                    'name' => $row['name'],
                    'price' => $row['price'],
                    'sort_order' => ($index + 1) * 10,
                    'active' => true,
                ]);
            }
        }
    }

    /**
     * @param mixed $rows
     * @return array<int, array{name: string, price: float}>
     */
    private function normalizeAdditionalRows(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $normalized = [];

        foreach (array_values($rows) as $row) {
            if (!is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $price = $row['price'] ?? null;

            if ($name === '' || $price === null || $price === '') {
                continue;
            }

            $numericPrice = round((float) $price, 2);

            if ($numericPrice < 0 || $numericPrice > 999) {
                continue;
            }

            $normalized[] = [
                'name' => mb_substr($name, 0, 20),
                'price' => $numericPrice,
            ];
        }

        return $normalized;
    }

    public function delete(Product $product, int $organizationId, int $unitId): void
    {
        if ((int) $product->organization_id !== $organizationId || (int) $product->unit_id !== $unitId) {
            throw new DomainException('Produto fora da unidade atual.');
        }

        if ($product->image_path) {
            $this->imageUploadService->deleteImageSet('r2', $product->image_path);
        }

        $product->delete();
    }
}
