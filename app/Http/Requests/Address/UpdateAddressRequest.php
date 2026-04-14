<?php

namespace App\Http\Requests\Address;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'user_id' => ['required', Rule::in([$userId])],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^\(?\d{2}\)?\s?\d{4,5}-?\d{4}$/'],
            'is_preferred' => ['nullable', 'boolean'],
            'is_alternative' => ['nullable', 'boolean'],
            'logradouro' => ['required', 'string', 'max:255'],
            'numero' => ['required', 'string', 'max:50'],
            'complemento' => ['nullable', 'string', 'max:255'],
            'bairro' => ['required', 'string', 'max:120'],
            'cidade' => ['required', 'string', 'max:120'],
            'estado' => ['required', 'string', 'size:2'],
            'cep' => ['required', 'regex:/^\d{5}-?\d{3}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.in' => 'O endereco so pode ser atualizado pelo proprio usuario.',
            'phone.regex' => 'Informe o celular com DDD valido.',
            'cep.regex' => 'Informe um CEP valido (00000-000).',
        ];
    }
}
