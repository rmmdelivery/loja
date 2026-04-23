<?php

namespace App\Http\Controllers\Gerente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gerente\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Services\ManagerOrderService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly ManagerOrderService $managerOrderService) {}

    public function index(Request $request, TenantContext $tenantContext)
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'fulfillment' => $request->input('fulfillment'),
        ];

        $orders = $this->managerOrderService->list(
            $filters,
            $organizationId,
            $unitId
        );
        $q = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'];
        $fulfillment = $filters['fulfillment'];
        $reconciliationReport = session('reconciliationReport')
            ?? $this->getLastReconciliationReport($organizationId, $unitId);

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

        return view('gerente.orders.index', compact('orders', 'paymentStatuses', 'fulfillmentStatuses', 'q', 'status', 'fulfillment', 'reconciliationReport'));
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

    public function receipt(Request $request, Order $order, TenantContext $tenantContext)
    {
        abort_unless(
            (int) $order->organization_id === $tenantContext->organizationId()
                && (int) $order->unit_id === $tenantContext->unitId(),
            403
        );

        $paper = (string) $request->query('paper', '80');
        $commonPaperWidths = [58, 60, 72, 76, 80, 82];
        $paperWidth = (int) $paper;

        if ($paperWidth < 48 || $paperWidth > 112) {
            $paperWidth = 80;
        }

        $autoPrint = $request->boolean('print');

        $order->loadMissing(['items.product', 'payment', 'unit.organization']);

        return view('gerente.orders.receipt', [
            'order' => $order,
            'paper' => (string) $paperWidth,
            'paperWidth' => $paperWidth,
            'commonPaperWidths' => $commonPaperWidths,
            'autoPrint' => $autoPrint,
        ]);
    }

    public function reconcile(TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $summary = $this->managerOrderService->reconcilePendingPayments(
            $organizationId,
            $unitId,
            50,
        );

        $message = sprintf(
            'Reconciliação concluída: %d verificado(s), %d atualizado(s), %d sem alteração, %d com falha.',
            $summary['total'],
            $summary['reconciled'],
            $summary['unchanged'],
            $summary['failed'],
        );

        $report = $this->buildReconciliationReport($summary, $message);
        $this->storeLastReconciliationReport($organizationId, $unitId, $report);

        return back()->with(
            'status',
            $message
        )->with('reconciliationReport', $report);
    }

    /**
     * @param array{total:int,reconciled:int,unchanged:int,failed:int} $summary
     * @return array{status:string,status_label:string,message:string,reconciled_at:string,total:int,reconciled:int,unchanged:int,failed:int}
     */
    private function buildReconciliationReport(array $summary, string $message): array
    {
        $status = 'warning';
        $statusLabel = 'Atenção';

        if ($summary['failed'] > 0) {
            $status = 'error';
            $statusLabel = 'Com falhas';
        } elseif ($summary['total'] === 0) {
            $status = 'warning';
            $statusLabel = 'Sem pendências';
        } elseif ($summary['reconciled'] > 0) {
            $status = 'success';
            $statusLabel = 'Funcionando';
        } elseif ($summary['unchanged'] > 0) {
            $status = 'success';
            $statusLabel = 'Sem alterações';
        }

        return [
            'status' => $status,
            'status_label' => $statusLabel,
            'message' => $message,
            'reconciled_at' => now()->toIso8601String(),
            'total' => $summary['total'],
            'reconciled' => $summary['reconciled'],
            'unchanged' => $summary['unchanged'],
            'failed' => $summary['failed'],
        ];
    }

    /**
     * @return array{status:string,status_label:string,message:string,reconciled_at:string,total:int,reconciled:int,unchanged:int,failed:int}|null
     */
    private function getLastReconciliationReport(int $organizationId, int $unitId): ?array
    {
        $stored = PlatformSetting::getValue($this->getReconciliationReportKey($organizationId, $unitId));

        if (! is_string($stored) || trim($stored) === '') {
            return null;
        }

        $decoded = json_decode($stored, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array{status:string,status_label:string,message:string,reconciled_at:string,total:int,reconciled:int,unchanged:int,failed:int} $report
     */
    private function storeLastReconciliationReport(int $organizationId, int $unitId, array $report): void
    {
        PlatformSetting::setValue(
            $this->getReconciliationReportKey($organizationId, $unitId),
            json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    private function getReconciliationReportKey(int $organizationId, int $unitId): string
    {
        return sprintf('orders.reconciliation_report.organization.%d.unit.%d', $organizationId, $unitId);
    }
}
