<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Services\WelcomePageService;
use App\Services\ServiceHoursService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __construct(
        private readonly WelcomePageService $welcomePageService,
        private readonly CartService $cartService,
        private readonly ServiceHoursService $serviceHoursService,
    ) {}

    public function index(TenantContext $tenantContext): View
    {
        $data = $this->welcomePageService->getViewData($tenantContext, $this->cartService);
        $data['isOpen']        = $this->serviceHoursService->isOpen($tenantContext);
        $data['closedMessage'] = $this->serviceHoursService->getNextOpeningLabel($tenantContext);

        return view('vitrine', $data);
    }

    public function sections(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $validated = $request->validate([
            'offset' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $offset = (int) ($validated['offset'] ?? 0);
        $limit = (int) ($validated['limit'] ?? WelcomePageService::SECTION_BATCH_SIZE);

        return response()->json($this->welcomePageService->getDeferredSectionsData($tenantContext, $offset, $limit));
    }

    public function combos(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $validated = $request->validate([
            'offset' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $offset = (int) ($validated['offset'] ?? 0);
        $limit = (int) ($validated['limit'] ?? WelcomePageService::COMBO_BATCH_SIZE);

        return response()->json($this->welcomePageService->getDeferredCombosData($tenantContext, $offset, $limit));
    }
}
