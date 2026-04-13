<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerOrderRequest;
use App\Models\Order;
use App\Services\CustomerOrderService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly CustomerOrderService $orderService,
        private readonly TenantContext $tenantContext
    )
    {
    }

    /**
     * Lista os pedidos do cliente autenticado, incluindo o último ticket (SAC) de cada pedido.
     */
    public function index(Request $request)
    {
        $orders = $this->orderService->listByUser($this->tenantContext);

        return view('customer.orders.index', compact('orders'));
    }

    /**
     * Cria um novo pedido para o usuário autenticado.
     */
    public function store(StoreCustomerOrderRequest $request)
    {
        $order = $this->orderService->createBasicOrder(
            $this->tenantContext,
            (float) $request->validated('total', 0)
        );

        return response()->json($order, 201);
    }

    /**
     * Exibe um pedido específico, garantindo que pertence ao usuário autenticado.
     */
    public function show(Request $request, Order $pedido)
    {
        $this->authorize('view', $pedido);

        $pedido = $this->orderService->loadDetails($this->tenantContext, $pedido);

        return view('customer.orders.show', ['order' => $pedido]);
    }

    /**
     * Rastreia um pedido com base no código de rastreio.
     */
    public function track(Request $request, string $code)
    {
        $order = $this->orderService->findByTrackingCode($this->tenantContext, $code);

        return response()->json([
            'tracking_code' => $order->tracking_code,
            'status'        => $order->status,
            'updated_at'    => $order->updated_at,
        ]);
    }
}
