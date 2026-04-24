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
            'selected_flavor_count' => ['nullable', 'integer', 'in:2,3'],
            'selected_product_ids'  => ['required', 'array', 'min:1', 'max:6'],
            'selected_product_ids.*' => ['required', 'integer', 'min:1'],
            // Pode vir como null, string ("none") ou numero do adicional.
            'selected_additional_id' => ['nullable'],
        ];
    }
}
