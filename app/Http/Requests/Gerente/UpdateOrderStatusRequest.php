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
            'fulfillment_status' => ['nullable', 'in:aguardando,separacao,preparado,em_transito,rota_entrega,entregue,problema,cancelado'],
            'tracking_code' => ['nullable', 'string', 'max:60'],
            'redirect_to' => ['nullable', 'string', 'max:500'],
        ];
    }
}
