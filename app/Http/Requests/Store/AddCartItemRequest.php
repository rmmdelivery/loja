<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qty' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'item_kind' => ['nullable', 'string', 'in:product,beverage'],
            'selected_size_id' => ['nullable', 'integer', 'min:1'],
            'selected_additional_id' => ['nullable', 'string', 'max:50'],
            'combo_item_quantities' => ['sometimes', 'array', 'max:40'],
            'combo_item_quantities.*.combo_item_id' => ['required_with:combo_item_quantities', 'integer', 'min:1'],
            'combo_item_quantities.*.quantity' => ['required_with:combo_item_quantities', 'integer', 'min:1', 'max:99'],
        ];
    }
}
