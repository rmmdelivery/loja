<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\DashboardMetricsService;
use App\Support\Tenancy\TenantContext;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardMetricsService $dashboardMetricsService) {}

    public function index(Request $request, TenantContext $tenantContext): View
    {
        $data = $this->dashboardMetricsService->compute(
            $tenantContext->organizationId(),
            $tenantContext->unitId()
        );

        return view('dashboard', [
            'receitaDia'           => $data->receitaDia,
            'receitaMes'           => $data->receitaMes,
            'qtdBebidasAtivas'     => $data->qtdBebidasAtivas,
            'qtdBebidasEmAlerta'   => $data->qtdBebidasEmAlerta,
            'totalSacAberto'       => $data->totalSacAberto,          // 'open' ou 'aberto'
            'pedidosSeparacao'     => collect($data->pedidosSeparacao),
            'qtdPedidosSeparacao'  => $data->qtdPedidosSeparacao,
            'bebidasEmAlerta'      => collect($data->bebidasEmAlerta),
        ]);
    }
}
