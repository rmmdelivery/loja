<?php

namespace App\Http\Requests\Auth;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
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
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'organization_name' => ['required', 'string', 'max:255'],
            'organization_slug' => [
                'required',
                'string',
                'regex:/^[a-z0-9\-]+$/',
                'max:50',
                Rule::unique(Organization::class, 'slug'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'organization_slug.regex' => 'O slug deve conter apenas letras, números e hífens.',
            'organization_slug.unique' => 'Este slug já está em uso.',
        ];
    }
}
