<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $organizationId = (int) ($this->user()?->organization_id ?? 0);

        return [
            'unit_name' => ['required', 'string', 'max:255'],
            'unit_slug' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('units', 'slug')->where(fn ($query) => $query->where('organization_id', $organizationId)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'unit_slug.regex' => 'O slug da filial deve conter apenas letras minúsculas, números e hífens.',
        ];
    }
}
