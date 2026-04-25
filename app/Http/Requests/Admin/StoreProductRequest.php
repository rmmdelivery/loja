<?php

namespace App\Http\Requests\Admin;

use App\Models\CatalogClass;
use App\Models\ProductAdditional;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Support\ViewErrorBag;

class StoreProductRequest extends FormRequest
{
    protected $redirectRoute = 'adm.produtos.create';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantContext = app(TenantContext::class);

        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')
                    ->where(fn($query) => $query
                        ->where('organization_id', $tenantContext->organizationId())
                        ->where('unit_id', $tenantContext->unitId())),
            ],
            'description' => ['nullable', 'string'],
            'catalog_class_id' => ['required', 'integer', 'exists:catalog_classes,id'],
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
            'extra_category_ids' => ['nullable', 'array'],
            'extra_category_ids.*' => ['integer', 'exists:catalog_classes,id'],
            'extras' => ['nullable', 'array'],
            'extras.*' => ['nullable', 'array'],
            'extras.*.*.name' => ['nullable', 'string', 'max:20', 'required_with:extras.*.*.price'],
            'extras.*.*.price' => ['nullable', 'numeric', 'min:0', 'max:999', 'required_with:extras.*.*.name'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $imageUrl = trim((string) $this->input('image_url', ''));
        $sizes = (array) $this->input('sizes', []);
        $extras = (array) $this->input('extras', []);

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

        foreach ($extras as $catalogClassId => $rows) {
            if (!is_array($rows)) {
                continue;
            }

            foreach ($rows as $index => $row) {
                if (!is_array($row) || !array_key_exists('price', $row)) {
                    continue;
                }

                $extras[$catalogClassId][$index]['price'] = $this->normalizeDecimalInput($row['price']);
            }
        }

        $this->merge([
            'image_source' => in_array($this->input('image_source'), ['upload', 'url', 'none'], true)
                ? $this->input('image_source')
                : 'none',
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'sizes' => $sizes,
            'extras' => $extras,
        ]);
    }

    private function normalizeDecimalInput(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        $normalized = trim($value);

        if ($normalized === '') {
            return $value;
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

    protected function failedValidation(Validator $validator): void
    {
        $tenantContext = app(TenantContext::class);

        $classes = CatalogClass::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->where('active', true)
            ->where('slug', '!=', 'bebidas')
            ->with([
                'subclasses' => fn($query) => $query->where('active', true)->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();

        $storedAdditionals = ProductAdditional::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('active', true)
            ->orderBy('catalog_class_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['catalog_class_id', 'name', 'price'])
            ->groupBy(fn(ProductAdditional $additional): string => (string) $additional->catalog_class_id)
            ->map(static function ($items): array {
                return $items->map(static function (ProductAdditional $additional): array {
                    return [
                        'name' => (string) $additional->name,
                        'price' => number_format((float) $additional->price, 2, '.', ''),
                    ];
                })->values()->all();
            })
            ->all();

        $errorBag = new ViewErrorBag();
        $errorBag->put('default', $validator->errors());

        $submissionReport = [
            'timestamp' => now()->format('d/m/Y H:i:s'),
            'status' => 'erro de validação',
            'environment' => app()->environment(),
            'request' => [
                'url' => $this->fullUrl(),
                'method' => $this->method(),
                'has_image' => $this->hasFile('image'),
                'payload' => $this->except(['_token', 'image']),
            ],
            'tenant' => [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
            ],
            'validation_errors' => $validator->errors()->all(),
        ];

        session()->put('adm.products.last_submission_report', $submissionReport);
        session()->put('adm.products.last_error_message', 'Confira os campos obrigatórios do produto.');
        session()->put('adm.products.last_debug_error', implode("\n", $validator->errors()->all()));
        session()->forget('adm.products.last_success_message');

        throw new HttpResponseException(
            response()->view('adm.produtos.create', [
                'classes' => $classes,
                'storedAdditionals' => $storedAdditionals,
                'errors' => $errorBag,
                'errorMessage' => 'Confira os campos obrigatórios do produto.',
                'debugError' => implode("\n", $validator->errors()->all()),
                'submissionReport' => $submissionReport,
            ], 422)
        );
    }
}
