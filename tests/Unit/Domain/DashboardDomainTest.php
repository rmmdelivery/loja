<?php

use App\Domain\Dashboard\DashboardDomain;

it('maps bebida em alerta row with expected motivo', function () {
    $domain = new DashboardDomain();

    $row = (object) [
        'id' => 1,
        'sku' => 'SKU-1',
        'name' => 'Bebida A',
        'stock' => 0,
        'price' => 12.5,
        'active' => 0,
    ];

    $mapped = $domain->mapBebidaEmAlertaRow($row);

    expect($mapped['motivo'])->toBe('inativa & estoque baixo')
        ->and($mapped['stock'])->toBe(0)
        ->and($mapped['price'])->toBe(12.5);
});
