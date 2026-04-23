<?php

namespace App\Http\Requests\Gerente;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:pending,paid,cancelled'],
            'fulfillment_status' => ['nullable', 'in:aguardando,em_transito,entregue,cancelado'],
            'tracking_code' => ['nullable', 'string', 'max:60'],
        ];
    }
}
