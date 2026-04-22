<?php

namespace App\Http\Requests\Auth;

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use App\Rules\CpfCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'cpf_cnpj' => ['required', 'string', 'size:11', new CpfCnpj(), 'unique:users,cpf_cnpj'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'organization_name' => ['required', 'string', 'max:255'],
            'organization_slug' => [
                'required',
                'string',
                'regex:/^[a-z0-9\-]+$/',
                'max:50',
                Rule::unique(Organization::class, 'slug'),
                Rule::unique(Unit::class, 'slug'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf_cnpj.unique' => 'Este CPF ja esta em uso.',
            'cpf_cnpj.size' => 'O CPF deve conter 11 digitos.',
            'organization_slug.regex' => 'O slug deve conter apenas letras, números e hífens.',
            'organization_slug.unique' => 'Este slug já está em uso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $digits = preg_replace('/\D+/', '', (string) $this->input('cpf_cnpj'));
        $organizationSlug = Str::lower(trim((string) $this->input('organization_slug')));

        $this->merge([
            'cpf_cnpj' => $digits,
            'organization_slug' => $organizationSlug,
        ]);
    }
}
