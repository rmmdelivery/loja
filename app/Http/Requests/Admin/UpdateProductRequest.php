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
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product->id)],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'active' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $imageUrl = trim((string) $this->input('image_url', ''));

        if ($imageUrl !== '' && str_starts_with(strtolower($imageUrl), 'www.')) {
            $imageUrl = 'https://' . $imageUrl;
        }

        $this->merge([
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
        ]);
    }
}
