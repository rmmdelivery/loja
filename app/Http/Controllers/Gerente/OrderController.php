<?php 

namespace App\Http\Controllers\Gerente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gerente\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\ManagerOrderService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly ManagerOrderService $managerOrderService)
    {
    }

    public function index(Request $request, TenantContext $tenantContext)
    {
        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'fulfillment' => $request->input('fulfillment'),
        ];

        $orders = $this->managerOrderService->list(
            $filters,
            $tenantContext->organizationId(),
            $tenantContext->unitId()
        );
        $q = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'];
        $fulfillment = $filters['fulfillment'];

        // opções para selects (inclui rota_entrega aqui também)
        $paymentStatuses = [
            'pending'   => 'Pendente',
            'paid'      => 'Pago',
            'cancelled' => 'Cancelado',
        ];

        $fulfillmentStatuses = [
            'aguardando'   => 'Aguardando',
            'separacao'    => 'Separação',
            'em_transito'  => 'Em trânsito',
            'rota_entrega' => 'Rota de entrega',
            'entregue'     => 'Entregue',
            'problema'     => 'Ocorrência',
            'cancelado'    => 'Cancelado',
        ];

        return view('gerente.orders.index', compact('orders','paymentStatuses','fulfillmentStatuses','q','status','fulfillment'));
    }

    public function update(UpdateOrderStatusRequest $request, Order $order, TenantContext $tenantContext)
    {
        $this->managerOrderService->update(
            $order,
            $request->validated(),
            $tenantContext->organizationId(),
            $tenantContext->unitId()
        );

        return back()->with('status', "Pedido #{$order->id} atualizado.");
    }

    public function reconcile(TenantContext $tenantContext)
    {
        $summary = $this->managerOrderService->reconcilePendingPayments(
            $tenantContext->organizationId(),
            $tenantContext->unitId(),
            50,
        );

        return back()->with(
            'status',
            sprintf(
                'Reconciliação concluída: %d verificado(s), %d atualizado(s), %d sem alteração, %d com falha.',
                $summary['total'],
                $summary['reconciled'],
                $summary['unchanged'],
                $summary['failed'],
            )
        );
    }
}
