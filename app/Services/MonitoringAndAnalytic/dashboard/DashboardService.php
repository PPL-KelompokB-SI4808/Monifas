<?php

namespace App\Services\MonitoringAndAnalytic\Dashboard;

use App\Enums\AssignmentStatus;
use App\Enums\FacilityCondition;
use App\Enums\ReportStatus;
use App\Models\Assignment;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    private const ACTIVE_ASSIGNMENT_STATUSES = [
        AssignmentStatus::Assigned,
        AssignmentStatus::Accepted,
        AssignmentStatus::InProgress,
    ];

    public function __construct(
        protected DashboardQueryService $queryService = new DashboardQueryService
    ) {}

    /**
     * Aggregate all dashboard analytics data for the given filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     kpi: array{
     *         active_reports: int,
     *         completed_reports: int,
     *         problematic_assets: int,
     *         maintenance_tasks: int
     *     },
     *     trends: array{
     *         labels: array<int, string>,
     *         datasets: array{
     *             incoming: array<int, int>,
     *             completed: array<int, int>
     *         }
     *     },
     *     technician_performance: array{
     *         summary: array{
     *             total_tasks: int,
     *             completed_tasks: int,
     *             completion_rate: float,
     *             avg_resolution_hours: float
     *         },
     *         technicians: array<int, array{
     *             officer_id: int,
     *             officer_name: string,
     *             employee_code: string,
     *             total_tasks: int,
     *             completed_tasks: int,
     *             active_tasks: int,
     *             completion_rate: float,
     *             avg_resolution_hours: float
     *         }>
     *     }
     * }
     */
    public function getDashboardData(array $filters = []): array
    {
        return [
            'kpi' => $this->getKpiSummary($filters),
            'trends' => $this->getReportTrends($filters),
            'technician_performance' => $this->getTechnicianPerformance($filters),
        ];
    }

    /**
     * Retrieve dropdown options for dashboard operational filters.
     *
     * @return array{
     *     locations: Collection<int, Location>,
     *     buildings: Collection<int, Building>,
     *     facilities: Collection<int, Facility>,
     *     officers: Collection<int, MaintenanceOfficer>,
     *     statuses: array<int, ReportStatus>
     * }
     */
    public function getFilterOptions(): array
    {
        return $this->queryService->getFilterOptions();
    }

    /**
     * Aggregate KPI summary cards: active reports, completed reports, problematic assets, and active maintenance tasks.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     active_reports: int,
     *     completed_reports: int,
     *     problematic_assets: int,
     *     maintenance_tasks: int
     * }
     */
    public function getKpiSummary(array $filters = []): array
    {
        $reportQuery = $this->queryService->applyReportFilters(Report::query(), $filters);

        $activeReports = (clone $reportQuery)
            ->whereNotIn('status', [ReportStatus::Completed, ReportStatus::Rejected])
            ->count();

        $completedReports = (clone $reportQuery)
            ->where('status', ReportStatus::Completed)
            ->count();

        $problematicAssets = Facility::query()
            ->where('condition', '!=', FacilityCondition::Good)
            ->when(filled($filters['location_id'] ?? null), fn (Builder $q) => $q->where('location_id', $filters['location_id']))
            ->when(filled($filters['building_id'] ?? null), fn (Builder $q) => $q->where('building_id', $filters['building_id']))
            ->when(filled($filters['facility_id'] ?? null), fn (Builder $q) => $q->where('id', $filters['facility_id']))
            ->count();

        $maintenanceTasks = $this->queryService->applyAssignmentFilters(Assignment::query(), $filters)
            ->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)
            ->count();

        return [
            'active_reports' => $activeReports,
            'completed_reports' => $completedReports,
            'problematic_assets' => $problematicAssets,
            'maintenance_tasks' => $maintenanceTasks,
        ];
    }

    /**
     * Calculate periodic report volume trends (incoming vs completed) formatted for Chart.js.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     labels: array<int, string>,
     *     datasets: array{
     *         incoming: array<int, int>,
     *         completed: array<int, int>
     *     }
     * }
     */
    public function getReportTrends(array $filters = [], int $months = 6): array
    {
        [$startDate, $endDate] = $this->queryService->resolveDateRange($filters, $months);
        $useDailyBuckets = $startDate->diffInDays($endDate) <= 31;
        $bucketFormat = $useDailyBuckets ? 'Y-m-d' : 'Y-m';

        $buckets = $this->initializeTrendBuckets($startDate, $endDate, $useDailyBuckets);

        $reports = $this->queryService->applyReportFilters(Report::query(), array_merge($filters, [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ]))->get(['id', 'status', 'created_at', 'completed_at']);

        foreach ($reports as $report) {
            $createdKey = $report->created_at?->format($bucketFormat);
            if ($createdKey !== null && isset($buckets[$createdKey])) {
                $buckets[$createdKey]['incoming']++;
            }

            $completedKey = $report->status === ReportStatus::Completed
                ? $report->completed_at?->format($bucketFormat)
                : null;
            if ($completedKey !== null && isset($buckets[$completedKey])) {
                $buckets[$completedKey]['completed']++;
            }
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'datasets' => [
                'incoming' => array_column($buckets, 'incoming'),
                'completed' => array_column($buckets, 'completed'),
            ],
        ];
    }

    /**
     * Calculate technician team task completion performance metrics.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     summary: array{
     *         total_tasks: int,
     *         completed_tasks: int,
     *         completion_rate: float,
     *         avg_resolution_hours: float
     *     },
     *     technicians: array<int, array{
     *         officer_id: int,
     *         officer_name: string,
     *         employee_code: string,
     *         total_tasks: int,
     *         completed_tasks: int,
     *         active_tasks: int,
     *         completion_rate: float,
     *         avg_resolution_hours: float
     *     }>
     * }
     */
    public function getTechnicianPerformance(array $filters = []): array
    {
        $assignments = $this->queryService->applyAssignmentFilters(Assignment::query(), $filters)
            ->with(['officer.user:id,name'])
            ->whereNotIn('status', [AssignmentStatus::Cancelled, AssignmentStatus::Reassigned])
            ->get(['id', 'officer_id', 'status', 'started_at', 'completed_at', 'created_at']);

        $technicians = $assignments
            ->groupBy('officer_id')
            ->map(fn (Collection $group, int|string $officerId): array => $this->summarizeTechnician($group, (int) $officerId))
            ->sortByDesc('completed_tasks')
            ->values()
            ->all();

        $totalTasks = $assignments->count();
        $completedAssignments = $assignments->where('status', AssignmentStatus::Completed);
        $completedTasks = $completedAssignments->count();

        return [
            'summary' => [
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'completion_rate' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0.0,
                'avg_resolution_hours' => $this->calculateAverageResolutionHours($completedAssignments),
            ],
            'technicians' => $technicians,
        ];
    }

    /**
     * Initialize empty daily or monthly trend buckets across the given window.
     *
     * @return array<string, array{label: string, incoming: int, completed: int}>
     */
    private function initializeTrendBuckets(Carbon $startDate, Carbon $endDate, bool $useDailyBuckets): array
    {
        $bucketFormat = $useDailyBuckets ? 'Y-m-d' : 'Y-m';
        $labelFormat = $useDailyBuckets ? 'd M' : 'M Y';
        $step = $useDailyBuckets ? '1 day' : '1 month';
        $periodStart = $useDailyBuckets ? $startDate->copy()->startOfDay() : $startDate->copy()->startOfMonth();
        $periodEnd = $useDailyBuckets ? $endDate->copy()->startOfDay() : $endDate->copy()->startOfMonth();

        $buckets = [];
        foreach (CarbonPeriod::create($periodStart, $step, $periodEnd) as $date) {
            if ($date === null) {
                continue;
            }
            $buckets[$date->format($bucketFormat)] = [
                'label' => $date->translatedFormat($labelFormat),
                'incoming' => 0,
                'completed' => 0,
            ];
        }

        return $buckets;
    }

    /**
     * Build performance metrics for a single technician's assignment group.
     *
     * @param  Collection<int, Assignment>  $officerAssignments
     * @return array{
     *     officer_id: int,
     *     officer_name: string,
     *     employee_code: string,
     *     total_tasks: int,
     *     completed_tasks: int,
     *     active_tasks: int,
     *     completion_rate: float,
     *     avg_resolution_hours: float
     * }
     */
    private function summarizeTechnician(Collection $officerAssignments, int $officerId): array
    {
        $officer = $officerAssignments->first()?->officer;
        $totalTasks = $officerAssignments->count();
        $completedAssignments = $officerAssignments->where('status', AssignmentStatus::Completed);
        $completedTasks = $completedAssignments->count();

        return [
            'officer_id' => $officerId,
            'officer_name' => $officer?->user->name ?? 'Teknisi #'.$officerId,
            'employee_code' => $officer !== null ? $officer->employee_code : '-',
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'active_tasks' => $officerAssignments->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)->count(),
            'completion_rate' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0.0,
            'avg_resolution_hours' => $this->calculateAverageResolutionHours($completedAssignments),
        ];
    }

    /**
     * Calculate average resolution time in hours for completed assignments.
     *
     * @param  Collection<int, Assignment>  $completedAssignments
     */
    protected function calculateAverageResolutionHours(Collection $completedAssignments): float
    {
        $durations = $completedAssignments
            ->filter(fn (Assignment $assignment): bool => $assignment->completed_at !== null)
            ->map(function (Assignment $assignment): float {
                $start = $assignment->started_at ?? $assignment->created_at;

                if ($start === null || $assignment->completed_at === null) {
                    return 0.0;
                }

                return max(0.0, $start->diffInMinutes($assignment->completed_at) / 60);
            });

        return $durations->isNotEmpty() ? round((float) $durations->avg(), 1) : 0.0;
    }
}
