<?php

namespace App\Domain\PizzaBuilder;

final class PizzaBuilderDomain
{
    /**
     * Garante que o número de sabores selecionados bate com flavors_allowed do template.
     *
     * @param int[] $selectedProductIds
     * @throws \DomainException
     */
    public function validateSlotCount(int $flavorsAllowed, array $selectedProductIds): void
    {
        $count = count($selectedProductIds);

        if ($count !== $flavorsAllowed) {
            throw new \DomainException(
                sprintf(
                    'Selecione exatamente %d sabor(es). Recebido: %d.',
                    $flavorsAllowed,
                    $count
                )
            );
        }
    }

    /**
     * Calcula o preço total somando a fração de cada sabor.
     * Cada slotPrice já é a fração: full_price / flavors_allowed.
     *
     * @param float[] $slotPrices
     */
    public function calculateTotalPrice(array $slotPrices): float
    {
        return round(array_sum(array_map('floatval', $slotPrices)), 2);
    }

    /**
     * Gera chave canônica para o item no carrinho.
     * Os IDs dos sabores são ordenados para evitar duplicatas de
     * "Calabresa + Frango" vs "Frango + Calabresa".
     *
     * @param int[] $selectedProductIds
     */
    public function buildLineKey(int $templateId, array $selectedProductIds, string $additionalId): string
    {
        $sorted = $selectedProductIds;
        sort($sorted);

        return sprintf(
            'pizza-builder-%d-%s-add-%s',
            $templateId,
            implode('-', $sorted),
            ($additionalId === '' || $additionalId === 'none') ? 'none' : $additionalId
        );
    }

    /**
     * Monta o texto-resumo legível do item.
     *
     * @param string[] $flavorNames
     */
    public function buildSummary(string $templateName, array $flavorNames, string $additionalName): string
    {
        $flavorCount = count($flavorNames);
        $base = sprintf('%s (%d sabores): %s', $templateName, $flavorCount, implode(' + ', $flavorNames));

        if ($additionalName !== '') {
            return $base . ' | Extra: ' . $additionalName;
        }

        return $base;
    }
}
