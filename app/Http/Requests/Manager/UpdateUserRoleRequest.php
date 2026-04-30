<?php

namespace App\Http\Requests\Manager;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'in:' . implode(',', [
                User::ROLE_CLIENTE,
                User::ROLE_ADM,
                User::ROLE_GERENTE,
                User::ROLE_PRODUCAO,
            ])],
        ];
    }
}
