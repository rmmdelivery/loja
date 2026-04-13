<?php

use App\Domain\Dashboard\DashboardDomain;

it('maps produto esgotado row with expected motivo', function () {
    $domain = new DashboardDomain();

    $row = (object) [
        'id' => 1,
        'sku' => 'SKU-1',
        'name' => 'Produto A',
        'stock' => 0,
        'price' => 12.5,
        'active' => 0,
    ];

    $mapped = $domain->mapProdutoEsgotadoRow($row);

    expect($mapped['motivo'])->toBe('inativo & estoque baixo')
        ->and($mapped['stock'])->toBe(0)
        ->and($mapped['price'])->toBe(12.5);
});
