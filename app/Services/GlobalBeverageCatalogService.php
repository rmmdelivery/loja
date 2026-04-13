<?php

namespace App\Services;

use App\Models\GlobalBeverage;

class GlobalBeverageCatalogService
{
    /**
     * @param array<string, mixed> $data
     */
    public function upsert(array $data): ?GlobalBeverage
    {
        $brand = trim((string) ($data['beverage_brand'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));

        if ($brand === '' || $name === '') {
            return null;
        }

        $barcode = trim((string) ($data['sku'] ?? ''));
        $barcode = $barcode !== '' ? preg_replace('/\D+/', '', $barcode) : null;

        $payload = [
            'brand' => $brand,
            'name' => $name,
            'volume_ml' => $this->normalizeVolumeMl($data['beverage_volume_ml'] ?? null),
            'package_type' => $this->normalizePackageType($data['beverage_package_type'] ?? null),
            'image_url' => $this->normalizeImageUrl($data['image_url'] ?? null),
            'active' => true,
        ];

        if (!empty($barcode)) {
            return GlobalBeverage::query()->updateOrCreate(
                ['barcode' => $barcode],
                array_merge($payload, ['barcode' => $barcode]),
            );
        }

        return GlobalBeverage::query()->updateOrCreate(
            [
                'brand' => $payload['brand'],
                'name' => $payload['name'],
                'volume_ml' => $payload['volume_ml'],
                'package_type' => $payload['package_type'],
            ],
            $payload,
        );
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

    private function normalizeVolumeMl(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $ml = (int) $value;

        return $ml > 0 ? $ml : null;
    }

    private function normalizePackageType(mixed $value): ?string
    {
        $normalized = trim((string) ($value ?? ''));

        return $normalized !== '' ? $normalized : null;
    }
}
