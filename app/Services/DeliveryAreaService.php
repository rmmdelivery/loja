<?php

namespace App\Services;

use App\Models\Address;
use App\Models\DeliveryZone;
use App\Models\StoreAddress;
use App\Support\Tenancy\TenantContext;

class DeliveryAreaService
{
    /**
     * @return array{available: bool, reason: ?string, distance_km: ?float, fee: ?float, zone_radius_km: ?float}
     */
    public function quoteForAddress(TenantContext $tenantContext, Address $address): array
    {
        $storeAddress = StoreAddress::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->first();

        if (! $storeAddress) {
            return $this->unavailable('A loja ainda nao configurou o endereco de origem da entrega.');
        }

        $zones = DeliveryZone::query()
            ->tenant($tenantContext->organizationId(), $tenantContext->unitId())
            ->where('ativo', true)
            ->orderBy('raio_km')
            ->orderBy('ordem')
            ->get();

        if ($zones->isEmpty()) {
            return $this->unavailable('A loja ainda nao configurou nenhuma faixa ativa de entrega.');
        }

        if ($address->latitude === null || $address->longitude === null) {
            return $this->unavailable('Nao foi possivel localizar as coordenadas do endereco informado.');
        }

        $distanceKm = $this->calculateDistanceKm(
            (float) $storeAddress->latitude,
            (float) $storeAddress->longitude,
            (float) $address->latitude,
            (float) $address->longitude,
        );

        $zone = $zones->first(fn (DeliveryZone $candidate): bool => (float) $candidate->raio_km >= $distanceKm);

        if (! $zone) {
            return [
                'available' => false,
                'reason' => 'Seu endereco esta fora da area de entrega desta loja.',
                'distance_km' => round($distanceKm, 2),
                'fee' => null,
                'zone_radius_km' => null,
            ];
        }

        return [
            'available' => true,
            'reason' => null,
            'distance_km' => round($distanceKm, 2),
            'fee' => round((float) $zone->valor, 2),
            'zone_radius_km' => round((float) $zone->raio_km, 2),
        ];
    }

    /**
     * @return array{available: bool, reason: string, distance_km: null, fee: null, zone_radius_km: null}
     */
    private function unavailable(string $reason): array
    {
        return [
            'available' => false,
            'reason' => $reason,
            'distance_km' => null,
            'fee' => null,
            'zone_radius_km' => null,
        ];
    }

    private function calculateDistanceKm(float $originLatitude, float $originLongitude, float $destinationLatitude, float $destinationLongitude): float
    {
        $earthRadiusKm = 6371.0088;

        $originLatitude = deg2rad($originLatitude);
        $originLongitude = deg2rad($originLongitude);
        $destinationLatitude = deg2rad($destinationLatitude);
        $destinationLongitude = deg2rad($destinationLongitude);

        $latitudeDelta = $destinationLatitude - $originLatitude;
        $longitudeDelta = $destinationLongitude - $originLongitude;

        $haversine = sin($latitudeDelta / 2) ** 2
            + cos($originLatitude) * cos($destinationLatitude) * sin($longitudeDelta / 2) ** 2;

        $centralAngle = 2 * atan2(sqrt($haversine), sqrt(1 - $haversine));

        return $earthRadiusKm * $centralAngle;
    }
}