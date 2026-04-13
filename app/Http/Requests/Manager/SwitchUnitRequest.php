<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SwitchUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole(['gerente', 'desenvolvedor']);
    }

    public function rules(): array
    {
        $organizationId = (int) ($this->user()?->organization_id ?? 0);

        return [
            'unit_id' => [
                'required',
                'integer',
                Rule::exists('units', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)
                    ->where('active', true)),
            ],
        ];
    }
}
