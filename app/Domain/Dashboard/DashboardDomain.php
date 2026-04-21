<?php

namespace App\Domain\Dashboard;

use Illuminate\Support\Carbon;

class DashboardDomain
{
    /**
     * @param object $row
     * @return array{id:int,total:float,created_at:?Carbon,customer_name:mixed,customer_email:mixed,fulfillment_status:mixed}
     */
    public function mapPedidoSeparacaoRow(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'total' => (float) ($row->total ?? 0),
            'created_at' => $row->created_at ? Carbon::parse($row->created_at) : null,
            'customer_name' => $row->customer_name,
            'customer_email' => $row->customer_email,
            'fulfillment_status' => $row->fulfillment_status,
        ];
    }

    /**
     * @param object $row
     * @return array{id:int,sku:mixed,name:string,stock:?int,price:float,active:int,motivo:string}
     */
    public function mapBebidaEmAlertaRow(object $row): array
    {
        $isInactive = (int) ($row->active ?? 0) === 0;
        $rawStock = $row->stock ?? null;
        $stock = is_numeric($rawStock) ? (int) $rawStock : null;

        if ($stock === null) {
            $motivo = $isInactive ? 'inativa' : 'estoque não informado';
        } else {
            $motivo = $isInactive && $stock <= 10
                ? 'inativa & estoque baixo'
                : ($isInactive
                    ? 'inativa'
                    : ($stock <= 0 ? 'sem estoque' : 'estoque baixo'));
        }

        return [
            'id' => (int) $row->id,
            'sku' => $row->sku,
            'name' => (string) $row->name,
            'stock' => $stock,
            'price' => (float) ($row->price ?? 0),
            'active' => (int) ($row->active ?? 0),
            'motivo' => $motivo,
        ];
    }
}
