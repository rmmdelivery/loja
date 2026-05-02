<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use RuntimeException;

class AddressService
{
    public function __construct(
        private readonly GeocodingService $geocodingService
    ) {}

    public function listByUser(int $userId): LengthAwarePaginator
    {
        return Address::query()
            ->where('user_id', $userId)
            ->latest()
            ->paginate(10);
    }

    public function firstByUser(int $userId): ?Address
    {
        return Address::query()->where('user_id', $userId)->first();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Address
    {
        $data = $this->attachTenantFromUser($data);
        $data = $this->appendCoordinates($data);

        return Address::create($data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(Address $address, array $data): Address
    {
        $data = $this->appendCoordinates($data);
        $address->update($data);

        return $address->fresh() ?? $address;
    }

    public function delete(Address $address): void
    {
        $address->delete();
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function appendCoordinates(array $data): array
    {
        try {
            $coordinates = $this->geocodingService->geocode([
                'cep' => (string) ($data['cep'] ?? ''),
                'logradouro' => (string) ($data['logradouro'] ?? ''),
                'numero' => (string) ($data['numero'] ?? ''),
                'bairro' => (string) ($data['bairro'] ?? ''),
                'cidade' => (string) ($data['cidade'] ?? ''),
                'estado' => (string) ($data['estado'] ?? ''),
            ]);
        } catch (RuntimeException) {
            return $data;
        }

        return array_merge($data, $coordinates);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function attachTenantFromUser(array $data): array
    {
        if (isset($data['organization_id'], $data['unit_id'])) {
            return $data;
        }

        $userId = isset($data['user_id']) ? (int) $data['user_id'] : 0;
        if ($userId <= 0) {
            return $data;
        }

        $user = User::query()->find($userId);
        if (! $user) {
            return $data;
        }

        $data['organization_id'] ??= (int) $user->organization_id;
        $data['unit_id'] ??= (int) $user->unit_id;

        return $data;
    }
}
