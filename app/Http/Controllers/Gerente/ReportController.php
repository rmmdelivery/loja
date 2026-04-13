<?php

namespace App\Http\Controllers\Gerente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gerente\ReportIndexRequest;
use App\Services\ManagerReportService;
use App\Support\Tenancy\TenantContext;

class ReportController extends Controller
{
    public function __construct(private readonly ManagerReportService $managerReportService)
    {
    }

    public function index(ReportIndexRequest $request, TenantContext $tenantContext)
    {
        $year = (int) $request->validated('year', now()->year);
        $compare = (bool) $request->boolean('compare', true);

        $data = $this->managerReportService->buildReportData(
            $year,
            $compare,
            $tenantContext->organizationId(),
            $tenantContext->unitId()
        );

        return view('gerente.relatorios.index', compact('data'));
    }
}
