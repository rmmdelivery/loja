<?php

namespace App\Http\Requests\Manager;

use App\Rules\CpfCnpj;
use Illuminate\Foundation\Http\FormRequest;

class StoreInternalUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'cpf_cnpj' => ['required', 'string', 'size:11', new CpfCnpj(), 'unique:users,cpf_cnpj'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $digits = preg_replace('/\D+/', '', (string) $this->input('cpf_cnpj'));

        $this->merge([
            'cpf_cnpj' => $digits,
        ]);
    }
}
