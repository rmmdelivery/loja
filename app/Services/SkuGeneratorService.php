<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

class SkuGeneratorService
{
    /**
     * Gera o próximo SKU sequencial disponível para o tenant.
     * Retorna o menor número não utilizado, iniciando em 1.
     */
    public function generateNextSku(int $organizationId, int $unitId): string
    {
        $nextNumber = DB::transaction(function () use ($organizationId, $unitId): int {
            // Lock para evitar race condition
            $skus = Product::query()
                ->where('organization_id', $organizationId)
                ->where('unit_id', $unitId)
                ->whereNotNull('sku')
                ->lockForUpdate()
                ->pluck('sku')
                ->map(static fn($sku): ?int => is_numeric($sku) ? (int) $sku : null)
                ->filter(static fn($num): bool => $num !== null)
                ->sort()
                ->values()
                ->toArray();

            // Encontrar o primeiro número não utilizado
            $nextNumber = 1;
            foreach ($skus as $sku) {
                if ($sku === $nextNumber) {
                    $nextNumber++;
                } elseif ($sku > $nextNumber) {
                    break;
                }
            }

            return $nextNumber;
        });

        return (string) $nextNumber;
    }
}
