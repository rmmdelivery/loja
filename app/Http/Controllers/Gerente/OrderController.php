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
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function __construct(private readonly ManagerOrderService $managerOrderService) {}

    public function index(Request $request, TenantContext $tenantContext)
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        $filters = [
            'q' => $request->input('q'),
            'status' => Order::normalizePaymentStatus((string) $request->input('status')),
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
            'pending'   => 'Aguardando',
            'approved'  => 'Pago',
            'in_process' => 'Processando',
            'denied'    => 'Recusado',
            'refunded'  => 'Reembolsado',
            'cancelled' => 'Cancelado',
        ];

        $fulfillmentStatuses = [
            'aguardando'   => 'Aguardando',
            'separacao'    => 'Separação',
            'preparado'    => 'Preparado',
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
        $payload = $request->validated();

        // Produção só pode ser alterada via botão "Finalizado" do Dashboard (KDS).
        if (($payload['source'] ?? null) !== 'dashboard_kds') {
            unset($payload['producao']);
        }

        $this->managerOrderService->update(
            $order,
            $payload,
            $tenantContext->organizationId(),
            $tenantContext->unitId()
        );

        $redirectTo = (string) $request->input('redirect_to', '');
        if ($redirectTo !== '' && str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//')) {
            return redirect($redirectTo)->with('status', "Pedido #{$order->id} atualizado.");
        }

        return back()->with('status', "Pedido #{$order->id} atualizado.");
    }

    public function receipt(Request $request, Order $order, TenantContext $tenantContext)
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();

        abort_unless(
            (int) $order->organization_id === $organizationId
                && (int) $order->unit_id === $unitId,
            403
        );

        $profiles = $this->getReceiptProfiles($organizationId, $unitId);
        $defaultProfile = $this->getDefaultReceiptProfile($organizationId, $unitId, $profiles);
        $profile = $this->normalizeProfileName((string) $request->query('profile', $defaultProfile));
        if (! array_key_exists($profile, $profiles)) {
            $profile = $defaultProfile;
        }

        $paper = (string) $request->query('paper', (string) ($profiles[$profile] ?? 80));
        $commonPaperWidths = [58, 60, 72, 76, 80, 82];
        $paperWidth = (int) $paper;

        if ($paperWidth < 48 || $paperWidth > 112) {
            $paperWidth = 80;
        }

        $autoPrint = $request->boolean('print');

        $order->loadMissing(['items.product', 'items.beverage', 'payment', 'unit.organization']);

        return view('gerente.orders.receipt', [
            'order' => $order,
            'paper' => (string) $paperWidth,
            'paperWidth' => $paperWidth,
            'commonPaperWidths' => $commonPaperWidths,
            'autoPrint' => $autoPrint,
            'profile' => $profile,
            'profiles' => $profiles,
        ]);
    }

    public function printSettings(TenantContext $tenantContext)
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();
        $profiles = $this->getReceiptProfiles($organizationId, $unitId);
        $defaultProfile = $this->getDefaultReceiptProfile($organizationId, $unitId, $profiles);

        return view('gerente.orders.print-settings', [
            'profiles' => $profiles,
            'defaultProfile' => $defaultProfile,
        ]);
    }

    public function savePrintSettings(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $organizationId = $tenantContext->organizationId();
        $unitId = $tenantContext->unitId();
        $action = (string) $request->input('action', 'save');

        $profiles = $this->getReceiptProfiles($organizationId, $unitId);

        if ($action === 'add') {
            $name = $this->normalizeProfileName((string) $request->input('profile_name'));
            $width = (int) $request->input('paper_width', 80);

            if ($name === '') {
                return back()->with('status', 'Informe um nome válido para o perfil.');
            }

            $profiles[$name] = $this->normalizePaperWidth($width);
        } else {
            // Em alterações, substitui toda a coleção para evitar perfis antigos órfãos.
            $profiles = [];
            $submittedWidths = $request->input('widths', []);

            if (is_array($submittedWidths)) {
                foreach ($submittedWidths as $name => $width) {
                    $normalizedName = $this->normalizeProfileName((string) $name);
                    if ($normalizedName === '') {
                        continue;
                    }

                    $profiles[$normalizedName] = $this->normalizePaperWidth((int) $width);
                }
            }
        }

        if ($profiles === []) {
            $profiles = ['padrao' => 80];
        }

        $defaultProfile = $this->normalizeProfileName((string) $request->input('default_profile', ''));
        if ($defaultProfile === '' || ! array_key_exists($defaultProfile, $profiles)) {
            $defaultProfile = array_key_first($profiles) ?: 'padrao';
        }

        $this->storeReceiptProfiles($organizationId, $unitId, $profiles, $defaultProfile);

        return redirect()
            ->route('gerente.pedidos.print-settings')
            ->with('status', 'Configuração de impressão salva com sucesso.');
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

    /**
     * @return array<string,int>
     */
    private function getReceiptProfiles(int $organizationId, int $unitId): array
    {
        $stored = PlatformSetting::getValue($this->getReceiptProfilesKey($organizationId, $unitId), '');

        if (! is_string($stored) || trim($stored) === '') {
            return ['padrao' => 80];
        }

        $decoded = json_decode($stored, true);

        if (! is_array($decoded)) {
            return ['padrao' => 80];
        }

        $profiles = [];

        foreach ($decoded as $name => $width) {
            $normalizedName = $this->normalizeProfileName((string) $name);
            if ($normalizedName === '') {
                continue;
            }

            $profiles[$normalizedName] = $this->normalizePaperWidth((int) $width);
        }

        return $profiles === [] ? ['padrao' => 80] : $profiles;
    }

    private function getDefaultReceiptProfile(int $organizationId, int $unitId, array $profiles): string
    {
        $stored = PlatformSetting::getValue($this->getReceiptDefaultProfileKey($organizationId, $unitId), '');
        $profile = $this->normalizeProfileName((string) $stored);

        if ($profile !== '' && array_key_exists($profile, $profiles)) {
            return $profile;
        }

        return array_key_first($profiles) ?: 'padrao';
    }

    /**
     * @param array<string,int> $profiles
     */
    private function storeReceiptProfiles(int $organizationId, int $unitId, array $profiles, string $defaultProfile): void
    {
        PlatformSetting::setValue(
            $this->getReceiptProfilesKey($organizationId, $unitId),
            json_encode($profiles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        PlatformSetting::setValue(
            $this->getReceiptDefaultProfileKey($organizationId, $unitId),
            $defaultProfile
        );
    }

    private function getReceiptProfilesKey(int $organizationId, int $unitId): string
    {
        return sprintf('orders.receipt.profiles.organization.%d.unit.%d', $organizationId, $unitId);
    }

    private function getReceiptDefaultProfileKey(int $organizationId, int $unitId): string
    {
        return sprintf('orders.receipt.default_profile.organization.%d.unit.%d', $organizationId, $unitId);
    }

    private function normalizePaperWidth(int $width): int
    {
        if ($width < 48 || $width > 112) {
            return 80;
        }

        return $width;
    }

    private function normalizeProfileName(string $name): string
    {
        $slug = Str::slug($name, '_');

        return trim($slug);
    }
}
