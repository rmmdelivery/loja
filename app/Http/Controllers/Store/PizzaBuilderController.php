<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddPizzaBuilderRequest;
use App\Services\PizzaBuilderService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PizzaBuilderController extends Controller
{
    public function __construct(private readonly PizzaBuilderService $pizzaBuilderService) {}

    public function index(TenantContext $tenantContext)
    {
        $pizzaBuilderData = $this->pizzaBuilderService->getBuilderData($tenantContext);

        return view('store.pizza-builder', compact('pizzaBuilderData'));
    }

    public function addToCart(AddPizzaBuilderRequest $request, TenantContext $tenantContext): JsonResponse
    {
        try {
            $result = $this->pizzaBuilderService->addToCart(
                $tenantContext,
                $request->validated()
            );

            return response()->json([
                'ok'      => true,
                'lineKey' => $result['lineKey'],
                'cart'    => $result['cart'],
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
