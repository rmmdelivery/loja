<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('produto');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')
                    ->where(fn($query) => $query
                        ->where('organization_id', (int) $product->organization_id)
                        ->where('unit_id', (int) $product->unit_id))
                    ->ignore($product->id),
            ],
            'description' => ['nullable', 'string'],
            'catalog_class_id' => ['sometimes', 'required', 'integer', 'exists:catalog_classes,id'],
            'catalog_subclass_id' => ['nullable', 'integer', 'exists:catalog_subclasses,id'],
            'active' => ['sometimes', 'boolean'],
            'image_source' => ['nullable', 'in:upload,url,none'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url'],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['nullable', 'array'],
            'sizes.*.name' => ['nullable', 'string', 'max:80'],
            'sizes.*.slice_count' => ['nullable', 'integer', 'min:1', 'max:99'],
            'sizes.*.diameter_cm' => ['nullable', 'numeric', 'min:1', 'max:999.99'],
            'sizes.*.flavors_allowed' => ['nullable', 'integer', 'min:1', 'max:10'],
            'sizes.*.price' => ['nullable', 'numeric', 'min:0', 'max:999'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $imageUrl = trim((string) $this->input('image_url', ''));
        $sizes = (array) $this->input('sizes', []);

        if ($imageUrl !== '' && str_starts_with(strtolower($imageUrl), 'www.')) {
            $imageUrl = 'https://' . $imageUrl;
        }

        foreach ($sizes as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $sizes[$index] = [
                'name' => trim((string) ($row['name'] ?? '')),
                'slice_count' => $this->normalizeIntegerInput($row['slice_count'] ?? null),
                'diameter_cm' => $this->normalizeDecimalInput($row['diameter_cm'] ?? null),
                'flavors_allowed' => $this->normalizeIntegerInput($row['flavors_allowed'] ?? null),
                'price' => $this->normalizeDecimalInput($row['price'] ?? null),
            ];
        }

        $this->merge([
            'image_source' => in_array($this->input('image_source'), ['upload', 'url', 'none'], true)
                ? $this->input('image_source')
                : 'none',
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'sizes' => $sizes,
        ]);
    }

    private function normalizeDecimalInput(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        $normalized = trim($value);

        if ($normalized === '') {
            return null;
        }

        return str_replace(',', '.', $normalized);
    }

    private function normalizeIntegerInput(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        $normalized = trim($value);

        return $normalized === '' ? null : $normalized;
    }
}
