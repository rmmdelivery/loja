<?php

namespace App\Http\Middleware;

use App\Services\ServiceHoursService;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWithinServiceHours
{
    public function __construct(
        private readonly ServiceHoursService $serviceHoursService,
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->serviceHoursService->isOpen($this->tenantContext)) {
            return $next($request);
        }

        $nextOpening = $this->serviceHoursService->getNextOpeningLabel($this->tenantContext);
        $message = "Estamos fechados no momento. {$nextOpening}.";

        if ($request->expectsJson()) {
            return response()->json([
                'closed'  => true,
                'message' => $message,
            ], 503);
        }

        return redirect()->route('vitrine')
            ->with('store_closed', $message);
    }
}
