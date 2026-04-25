<?php

namespace App\Http\Requests\Address;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAddressRequest extends FormRequest
{
    protected string $normalizedPhoneDigits = '';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizedPhoneDigits = $this->onlyDigits((string) $this->input('phone', ''));
    }

    public function rules(): array
    {
        $userId = $this->user()->id;
        $organizationId = (int) $this->user()->organization_id;
        $unitId = (int) $this->user()->unit_id;
        $addressId = $this->route('endereco')?->id;

        return [
            'user_id' => ['required', Rule::in([$userId])],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'regex:/^\(?\d{2}\)?\s?\d{4,5}-?\d{4}$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($addressId, $organizationId, $unitId): void {
                    if ($this->normalizedPhoneDigits === '') {
                        return;
                    }

                    if (\App\Models\Address::query()
                        ->where('organization_id', $organizationId)
                        ->where('unit_id', $unitId)
                        ->where('phone_digits', $this->normalizedPhoneDigits)
                        ->when($addressId !== null, fn($query) => $query->whereKeyNot($addressId))
                        ->exists()
                    ) {
                        $fail('Ja existe um endereco cadastrado para este telefone.');
                    }
                },
            ],
            'is_preferred' => ['nullable', 'boolean'],
            'is_alternative' => ['nullable', 'boolean'],
            'logradouro' => ['required', 'string', 'max:255'],
            'numero' => ['required', 'string', 'max:50'],
            'complemento' => ['nullable', 'string', 'max:255'],
            'bairro' => ['required', 'string', 'max:120'],
            'cidade' => ['required', 'string', 'max:120'],
            'estado' => ['required', 'string', 'size:2'],
            'cep' => ['required', 'regex:/^\d{5}-?\d{3}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.in' => 'O endereco so pode ser atualizado pelo proprio usuario.',
            'phone.regex' => 'Informe o celular com DDD valido.',
            'cep.regex' => 'Informe um CEP valido (00000-000).',
        ];
    }

    private function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }
}
