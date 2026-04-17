<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\MercadoPagoService;
use Illuminate\Console\Command;

class ReconcileMercadoPagoPaymentsCommand extends Command
{
    protected $signature = 'mercado-pago:reconcile-payments
                            {--order-id= : Reconcilia apenas um pedido especifico}
                            {--organization-id= : Filtra por organizacao}
                            {--unit-id= : Filtra por filial}
                            {--limit=100 : Quantidade maxima de pedidos por execucao}';

    protected $description = 'Reconcilia pagamentos pendentes do Mercado Pago consultando a API';

    public function __construct(private readonly MercadoPagoService $mercadoPagoService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $orderId = $this->option('order-id');
        $organizationId = $this->option('organization-id');
        $unitId = $this->option('unit-id');

        $query = Order::query()
            ->with(['payment', 'unit.organization'])
            ->whereNotNull('mercado_pago_payment_id')
            ->whereHas('payment')
            ->when($orderId, fn ($builder) => $builder->whereKey((int) $orderId))
            ->when($organizationId, fn ($builder) => $builder->where('organization_id', (int) $organizationId))
            ->when($unitId, fn ($builder) => $builder->where('unit_id', (int) $unitId))
            ->where(function ($builder): void {
                $builder->where('status', 'pending')
                    ->orWhere('payment_status', 'pending')
                    ->orWhere('payment_status', 'in_process')
                    ->orWhereHas('payment', function ($paymentQuery): void {
                        $paymentQuery->whereIn('status', ['pending', 'in_process']);
                    });
            })
            ->orderBy('id')
            ->limit($limit);

        $orders = $query->get();

        if ($orders->isEmpty()) {
            $this->info('Nenhum pagamento pendente encontrado para reconciliar.');

            return self::SUCCESS;
        }

        $reconciled = 0;
        $unchanged = 0;
        $failed = 0;

        $this->info(sprintf('Reconciliação iniciada para %d pedido(s).', $orders->count()));

        foreach ($orders as $order) {
            try {
                $changed = $this->mercadoPagoService->reconcileOrderPayment($order);

                if ($changed) {
                    $reconciled++;
                    $this->line(sprintf('Pedido #%d reconciliado.', $order->id));
                } else {
                    $unchanged++;
                    $this->line(sprintf('Pedido #%d sem alteracao.', $order->id));
                }
            } catch (\Throwable $exception) {
                $failed++;
                $this->error(sprintf('Pedido #%d falhou: %s', $order->id, $exception->getMessage()));
            }
        }

        $this->newLine();
        $this->info(sprintf(
            'Resumo: %d reconciliado(s), %d sem alteracao, %d com falha.',
            $reconciled,
            $unchanged,
            $failed,
        ));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}