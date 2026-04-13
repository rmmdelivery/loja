<?php

namespace App\Services;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Arr;

class BeverageBarcodeLookupService
{
    public function __construct(private readonly HttpFactory $http)
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function lookup(string $barcode): ?array
    {
        $response = $this->http
            ->baseUrl((string) config('services.open_food_facts.base_url'))
            ->acceptJson()
            ->timeout(10)
            ->get('/api/v2/product/' . urlencode($barcode) . '.json', [
                'fields' => implode(',', [
                    'code',
                    'product_name',
                    'brands',
                    'quantity',
                    'categories',
                    'image_url',
                    'image_front_url',
                    'product_name_pt',
                ]),
            ]);

        if (! $response->ok()) {
            return null;
        }

        $payload = $response->json();
        $product = Arr::get($payload, 'product');

        if (! is_array($product)) {
            return null;
        }

        $name = trim((string) ($product['product_name_pt'] ?? $product['product_name'] ?? ''));
        $brand = trim((string) ($product['brands'] ?? ''));
        $quantity = trim((string) ($product['quantity'] ?? ''));
        $category = trim((string) ($product['categories'] ?? ''));
        $imageUrl = trim((string) ($product['image_front_url'] ?? $product['image_url'] ?? ''));
        $volumeMl = $this->extractVolumeMl($quantity);
        $packageType = $this->guessPackageType($name, $quantity, $category);

        if ($name === '') {
            return null;
        }

        return [
            'barcode' => (string) ($product['code'] ?? $barcode),
            'name' => $name,
            'brand' => $brand,
            'quantity' => $quantity,
            'volume_ml' => $volumeMl,
            'package_type' => $packageType,
            'category' => $category,
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'description' => $this->buildDescription($brand, $quantity, $category),
        ];
    }

    private function buildDescription(string $brand, string $quantity, string $category): string
    {
        $parts = array_filter([
            $brand !== '' ? 'Marca: ' . $brand : null,
            $quantity !== '' ? 'Volume: ' . $quantity : null,
            $category !== '' ? 'Categoria: ' . $category : null,
        ]);

        return implode(PHP_EOL, $parts);
    }

    private function extractVolumeMl(string $quantity): ?int
    {
        $value = strtolower(trim($quantity));

        if ($value === '') {
            return null;
        }

        if (preg_match('/([0-9]+(?:[\.,][0-9]+)?)\s*l\b/i', $value, $matches) === 1) {
            $liters = (float) str_replace(',', '.', $matches[1]);
            return (int) round($liters * 1000);
        }

        if (preg_match('/([0-9]+)\s*ml\b/i', $value, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function guessPackageType(string $name, string $quantity, string $category): ?string
    {
        $text = strtolower($name . ' ' . $quantity . ' ' . $category);

        if (str_contains($text, 'long neck')) {
            return 'long_neck';
        }

        if (str_contains($text, 'lata') || str_contains($text, 'can')) {
            return 'lata';
        }

        if (str_contains($text, 'pet')) {
            return 'pet';
        }

        if (str_contains($text, 'garrafa')) {
            return 'garrafa';
        }

        if (str_contains($text, 'vidro') || str_contains($text, 'glass')) {
            return 'vidro';
        }

        return null;
    }
}
