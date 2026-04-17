<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeocodingService
{
    /**
     * @param array{cep:string,logradouro:string,numero:string,bairro:string,cidade:string,estado:string} $address
     * @return array{latitude: float, longitude: float}
     */
    public function geocode(array $address): array
    {
        $query = $this->buildQuery($address);

        $response = Http::baseUrl((string) config('services.geocoding.base_url'))
            ->timeout(10)
            ->retry(2, 250)
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => (string) config('services.geocoding.user_agent', 'loja-delivery/1.0'),
            ])
            ->get('/search', [
                'format' => 'jsonv2',
                'limit' => 1,
                'countrycodes' => 'br',
                'q' => $query,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Nao foi possivel consultar as coordenadas do endereco.');
        }

        $result = $response->json();

        if (! is_array($result) || ! isset($result[0]['lat'], $result[0]['lon'])) {
            throw new RuntimeException('Nao foi possivel localizar o endereco informado no mapa.');
        }

        return [
            'latitude' => (float) $result[0]['lat'],
            'longitude' => (float) $result[0]['lon'],
        ];
    }

    /**
     * @param array{cep:string,logradouro:string,numero:string,bairro:string,cidade:string,estado:string} $address
     */
    private function buildQuery(array $address): string
    {
        $parts = [
            trim($address['logradouro'] . ', ' . $address['numero']),
            trim($address['bairro']),
            trim($address['cidade']),
            trim($address['estado']),
            trim($address['cep']),
            'Brasil',
        ];

        return implode(', ', array_values(array_filter($parts, static fn (string $part): bool => $part !== '')));
    }
}