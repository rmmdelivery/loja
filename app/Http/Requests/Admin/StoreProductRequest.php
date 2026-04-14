<?php

namespace App\Http\Requests\Admin;

use App\Models\CatalogClass;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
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

    protected function failedValidation(Validator $validator): void
    {
        $tenantContext = app(TenantContext::class);

        $classes = CatalogClass::query()
            ->where('organization_id', $tenantContext->organizationId())
            ->where('unit_id', $tenantContext->unitId())
            ->where('active', true)
            ->where('slug', '!=', 'bebidas')
            ->with([
                'subclasses' => fn ($query) => $query->where('active', true)->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();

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
                'errors' => $errorBag,
                'errorMessage' => 'Confira os campos obrigatórios do produto.',
                'debugError' => implode("\n", $validator->errors()->all()),
                'submissionReport' => $submissionReport,
            ], 422)
        );
    }
}
