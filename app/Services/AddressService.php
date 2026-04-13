<?php

namespace App\Services;

use App\Models\Address;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AddressService
{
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
        return Address::create($data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(Address $address, array $data): void
    {
        $address->update($data);
    }

    public function delete(Address $address): void
    {
        $address->delete();
    }
}
