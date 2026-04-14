<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    protected $redirectRoute = 'adm.produtos.create';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100', 'unique:products,sku'],
            'description' => ['nullable', 'string'],
            'catalog_class_id' => ['required', 'integer', 'exists:catalog_classes,id'],
            'catalog_subclass_id' => ['nullable', 'integer', 'exists:catalog_subclasses,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'active' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url'],
            'sizes' => ['nullable', 'array'],
            'sizes.broto' => ['nullable', 'numeric', 'min:0'],
            'sizes.normal' => ['nullable', 'numeric', 'min:0'],
            'sizes.gigante' => ['nullable', 'numeric', 'min:0'],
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
