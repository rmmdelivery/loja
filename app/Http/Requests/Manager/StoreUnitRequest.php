<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'unit_name' => ['required', 'string', 'max:255'],
            'unit_slug' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9]+$/',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $slug = (string) $this->input('unit_slug', '');

        // lowercase + remove acentos + remove espaços e caracteres especiais
        $this->merge([
            'unit_slug' => Str::slug($slug, ''),
        ]);
    }

    public function messages(): array
    {
        return [
            'unit_slug.regex' => 'O slug da filial deve conter apenas letras minúsculas e números (sem caracteres especiais).',
            'unit_slug.unique' => 'Este slug de filial já está em uso.',
        ];
    }
}
