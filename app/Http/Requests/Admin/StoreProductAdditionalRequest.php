<?php

namespace App\Http\Requests\Admin;

use App\Models\CatalogClass;
use App\Models\ProductAdditional;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;

class StoreProductAdditionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'extra_subclass_ids' => ['required', 'array', 'min:1'],
            'extra_subclass_ids.*' => ['integer', 'exists:catalog_subclasses,id'],
            'extras' => ['required', 'array'],
            'extras.*' => ['nullable', 'array'],
            'extras.*.*.name' => ['nullable', 'string', 'max:20', 'required_with:extras.*.*.price'],
            'extras.*.*.price' => ['nullable', 'numeric', 'min:0', 'max:999', 'required_with:extras.*.*.name'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $extras = (array) $this->input('extras', []);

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
            'extras' => $extras,
        ]);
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
            ->orderBy('catalog_subclass_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['catalog_class_id', 'catalog_subclass_id', 'name', 'price'])
            ->groupBy(fn(ProductAdditional $additional): string => (string) $additional->catalog_subclass_id)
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
                'payload' => $this->except(['_token']),
            ],
            'tenant' => [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id' => $tenantContext->unitId(),
            ],
            'validation_errors' => $validator->errors()->all(),
        ];

        session()->put('adm.products.last_submission_report', $submissionReport);
        session()->put('adm.products.last_error_message', 'Confira os campos obrigatórios dos adicionais.');
        session()->put('adm.products.last_debug_error', implode("\n", $validator->errors()->all()));
        session()->forget('adm.products.last_success_message');

        throw new HttpResponseException(
            response()->view('adm.produtos.create', [
                'classes' => $classes,
                'storedAdditionals' => $storedAdditionals,
                'errors' => $errorBag,
                'errorMessage' => 'Confira os campos obrigatórios dos adicionais.',
                'debugError' => implode("\n", $validator->errors()->all()),
                'submissionReport' => $submissionReport,
            ], 422)
        );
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
}
