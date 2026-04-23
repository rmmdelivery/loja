<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

class AddPizzaBuilderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'template_id'           => ['required', 'integer', 'min:1'],
            'selected_product_ids'  => ['required', 'array', 'min:1', 'max:6'],
            'selected_product_ids.*' => ['required', 'integer', 'min:1'],
            'selected_additional_id' => ['nullable', 'string', 'max:50'],
        ];
    }
}
