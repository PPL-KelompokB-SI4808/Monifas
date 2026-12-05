<?php

namespace App\Http\Controllers\MonitoringAndAnalytic\SlaMonitoring;

use App\Http\Controllers\Controller;
use App\Http\Requests\MonitoringAndAnalytic\SlaMonitoring\SlaMonitoringFilterRequest;
use App\Services\MonitoringAndAnalytic\SlaMonitoring\SlaMonitoringService;
use Illuminate\View\View;

class SlaMonitoringController extends Controller
{
    public function __construct(protected SlaMonitoringService $slaMonitoringService) {}

    /**
     * Display SLA compliance metrics and monitored assignments.
     */
    public function index(SlaMonitoringFilterRequest $request): View
    {
        $this->slaMonitoringService->syncLogs();
        $filters = $request->validated();

        return view('pages.dashboard.monitoring-and-analytic.sla-monitoring.index', [
            'filters' => $filters,
            'summary' => $this->slaMonitoringService->getComplianceSummary($filters),
            'activeAssignments' => $this->slaMonitoringService->getActiveAssignments($filters),
            'breachLogs' => $this->slaMonitoringService->paginateBreachLogs($filters),
            'officerEvaluation' => $this->slaMonitoringService->getOfficerEvaluation($filters),
            'priorityBreakdown' => $this->slaMonitoringService->getPriorityBreakdown($filters),
            'workloadDistribution' => $this->slaMonitoringService->getWorkloadDistribution($filters),
            'filterOptions' => $this->slaMonitoringService->getFilterOptions(),
        ]);
    }
}
