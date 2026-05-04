<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $unit = $this->route('unit');
        $isHeadquarters = is_object($unit) && $unit->is_headquarters;

        return [
            'unit_name' => $isHeadquarters ? ['nullable', 'string', 'max:255'] : ['required', 'string', 'max:255'],
            'unit_slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+$/'],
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
            'unit_slug.regex' => 'O slug só pode conter letras minúsculas e números, sem espaços ou caracteres especiais.',
        ];
    }
}
