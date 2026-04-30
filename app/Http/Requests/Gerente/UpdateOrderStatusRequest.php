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
            'fulfillment_status' => ['nullable', 'in:aguardando,em_transito,entregue,cancelado'],
            'producao' => ['nullable', 'in:aguardando,preparado'],
            'source' => ['nullable', 'string', 'in:dashboard_kds'],
            'tracking_code' => ['nullable', 'string', 'max:60'],
            'redirect_to' => ['nullable', 'string', 'max:500'],
        ];
    }
}
