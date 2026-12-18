<?php

namespace App\Services\MonitoringAndAnalytic\SlaMonitoring;

use App\Enums\AssignmentStatus;
use App\Enums\SlaComplianceStatus;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\ReportPriority;
use App\Models\SlaLog;
use App\Services\UsersAndAccess\Users\NotificationService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SlaMonitoringService
{
    private const ACTIVE_ASSIGNMENT_STATUSES = [
        AssignmentStatus::Assigned,
        AssignmentStatus::Accepted,
        AssignmentStatus::InProgress,
    ];

    protected SlaLogSyncService $syncService;

    /**
     * Create a new SLA monitoring service.
     */
    public function __construct(
        protected NotificationService $notificationService,
        ?SlaLogSyncService $syncService = null
    ) {
        $this->syncService = $syncService ?? new SlaLogSyncService($notificationService);
    }

    /**
     * Evaluate the resolution SLA status for an assignment.
     */
    public function evaluateAssignment(
        Assignment $assignment,
        ?CarbonInterface $now = null
    ): ?SlaComplianceStatus {
        return $assignment->evaluateSlaStatus($now);
    }

    /**
     * Get whole minutes remaining until the assignment's resolution deadline.
     */
    public function remainingMinutes(Assignment $assignment, ?CarbonInterface $now = null): int
    {
        return $assignment->slaRemainingMinutes($now);
    }

    /**
     * Synchronize SLA logs for active and completed assignments.
     *
     * @return array{created: int, updated: int, new_breaches: int}
     */
    public function syncLogs(?CarbonInterface $now = null): array
    {
        return $this->syncService->syncLogs($now);
    }

    /**
     * Get assignment and recorded-log metrics for the selected filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     active_assignments: int,
     *     approaching_deadline: int,
     *     overdue: int,
     *     met: int,
     *     recorded_breaches: int,
     *     compliance_rate: float|null
     * }
     */
    public function getComplianceSummary(array $filters = [], ?CarbonInterface $now = null): array
    {
        $currentTime = $now ?? Carbon::now();
        $activeAssignments = $this->applyDateAndScopeFilters(Assignment::query(), $filters, 'sla_resolution_due_at')
            ->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)
            ->get(['id', 'status', 'created_at', 'sla_resolution_due_at']);

        $approachingDeadline = 0;
        $overdue = 0;

        foreach ($activeAssignments as $assignment) {
            $status = $assignment->evaluateSlaStatus($currentTime);

            if ($status === SlaComplianceStatus::ApproachingDeadline) {
                $approachingDeadline++;
            } elseif ($status === SlaComplianceStatus::Breached) {
                $overdue++;
            }
        }

        $logQuery = $this->applyDateAndScopeFilters(SlaLog::query(), $filters, 'due_at');
        $met = (clone $logQuery)->where('compliance_status', SlaComplianceStatus::Met->value)->count();
        $recordedBreaches = (clone $logQuery)->where('compliance_status', SlaComplianceStatus::Breached->value)->count();

        return [
            'active_assignments' => $activeAssignments->count(),
            'approaching_deadline' => $approachingDeadline,
            'overdue' => $overdue,
            'met' => $met,
            'recorded_breaches' => $recordedBreaches,
            'compliance_rate' => $this->complianceRate($met, $recordedBreaches),
        ];
    }

    /**
     * Get active assignments with their current SLA status and remaining time.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Assignment>
     */
    public function getActiveAssignments(array $filters = [], ?CarbonInterface $now = null): Collection
    {
        $currentTime = $now ?? Carbon::now();
        $assignments = $this->applyDateAndScopeFilters(Assignment::query(), $filters, 'sla_resolution_due_at')
            ->with(['report.priority', 'report.facility', 'officer.user'])
            ->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)
            ->orderBy('sla_resolution_due_at')
            ->orderBy('id')
            ->get();

        $assignments->each(function (Assignment $assignment) use ($currentTime): void {
            $assignment->setAttribute('sla_compliance_status', $assignment->evaluateSlaStatus($currentTime));
            $assignment->setAttribute('remaining_minutes', $assignment->slaRemainingMinutes($currentTime));
        });

        return $assignments;
    }

    /**
     * Get active assignment counts grouped by maintenance officer.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array{officer_id: int, officer_name: string, active_tasks: int}>
     */
    public function getWorkloadDistribution(array $filters = []): Collection
    {
        return $this->applyDateAndScopeFilters(Assignment::query(), $filters, 'sla_resolution_due_at')
            ->select('officer_id')
            ->selectRaw('COUNT(*) as active_tasks')
            ->with('officer.user')
            ->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)
            ->groupBy('officer_id')
            ->orderByDesc('active_tasks')
            ->orderBy('officer_id')
            ->get()
            ->map(fn (Assignment $assignment): array => $this->mapWorkloadRow($assignment));
    }

    /**
     * Retrieve options for the monitoring page filters.
     *
     * @return array{
     *     officers: Collection<int, MaintenanceOfficer>,
     *     priorities: Collection<int, ReportPriority>
     * }
     */
    public function getFilterOptions(): array
    {
        return [
            'officers' => MaintenanceOfficer::query()
                ->where('is_active', true)
                ->with('user:id,name')
                ->orderBy('employee_code')
                ->get(['id', 'user_id', 'employee_code']),
            'priorities' => ReportPriority::query()
                ->where('is_active', true)
                ->orderedByUrgency()
                ->get(['id', 'name', 'level']),
        ];
    }

    /**
     * Paginate recorded SLA breaches.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SlaLog>
     */
    public function paginateBreachLogs(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->applyDateAndScopeFilters(SlaLog::query(), $filters, 'due_at')
            ->where('compliance_status', SlaComplianceStatus::Breached->value)
            ->with(['assignment', 'report', 'officer.user'])
            ->orderByDesc('breach_logged_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Aggregate SLA performance per maintenance officer.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array{
     *     officer_id: int,
     *     officer_name: string,
     *     total: int,
     *     met: int,
     *     breached: int,
     *     compliance_rate: float|null,
     *     average_delay_minutes: float|null
     * }>
     */
    public function getOfficerEvaluation(array $filters = []): Collection
    {
        return $this->baseLogAggregationQuery($filters, 'officer_id')
            ->selectRaw(
                'AVG(CASE WHEN compliance_status = ? THEN delay_minutes END) as average_delay_minutes',
                [SlaComplianceStatus::Breached->value]
            )
            ->with('officer.user')
            ->get()
            ->map(fn (SlaLog $slaLog): array => $this->mapOfficerEvaluationRow($slaLog))
            ->sort(fn (array $first, array $second): int => $this->compareOfficerEvaluations($first, $second))
            ->values();
    }

    /**
     * Aggregate SLA outcomes per priority name.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array{
     *     priority_level: string,
     *     total: int,
     *     met: int,
     *     breached: int,
     *     compliance_rate: float|null
     * }>
     */
    public function getPriorityBreakdown(array $filters = []): Collection
    {
        return $this->baseLogAggregationQuery($filters, 'priority_level')
            ->orderBy('priority_level')
            ->get()
            ->map(function (SlaLog $slaLog): array {
                $met = (int) $slaLog->getAttribute('met_count');
                $breached = (int) $slaLog->getAttribute('breached_count');

                return [
                    'priority_level' => (string) $slaLog->priority_level,
                    'total' => (int) $slaLog->getAttribute('total'),
                    'met' => $met,
                    'breached' => $breached,
                    'compliance_rate' => $this->complianceRate($met, $breached),
                ];
            });
    }

    /**
     * Build a shared grouped SLA log aggregation query for officer or priority breakdowns.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<SlaLog>
     */
    private function baseLogAggregationQuery(array $filters, string $groupColumn): Builder
    {
        return $this->applyDateAndScopeFilters(SlaLog::query(), $filters, 'due_at')
            ->select($groupColumn)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN compliance_status = ? THEN 1 ELSE 0 END) as met_count', [SlaComplianceStatus::Met->value])
            ->selectRaw('SUM(CASE WHEN compliance_status = ? THEN 1 ELSE 0 END) as breached_count', [SlaComplianceStatus::Breached->value])
            ->groupBy($groupColumn);
    }

    /**
     * Apply date window, officer, and priority filters to Assignment or SlaLog queries.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<TModel>
     */
    private function applyDateAndScopeFilters(Builder $query, array $filters, string $dateColumn): Builder
    {
        return $query
            ->when(filled($filters['start_date'] ?? null), function (Builder $q) use ($filters, $dateColumn): void {
                $q->where($dateColumn, '>=', Carbon::parse((string) $filters['start_date'])->startOfDay());
            })
            ->when(filled($filters['end_date'] ?? null), function (Builder $q) use ($filters, $dateColumn): void {
                $q->where($dateColumn, '<=', Carbon::parse((string) $filters['end_date'])->endOfDay());
            })
            ->when(filled($filters['officer_id'] ?? null), fn (Builder $q) => $q->where('officer_id', $filters['officer_id']))
            ->when(filled($filters['priority_id'] ?? null), function (Builder $q) use ($filters): void {
                $q->whereHas('report.priority', fn (Builder $pq) => $pq->whereKey($filters['priority_id']));
            });
    }

    /**
     * Map an aggregated Assignment row to a workload distribution entry.
     *
     * @return array{officer_id: int, officer_name: string, active_tasks: int}
     */
    private function mapWorkloadRow(Assignment $assignment): array
    {
        $officerId = (int) $assignment->officer_id;

        return [
            'officer_id' => $officerId,
            'officer_name' => $assignment->officer?->user->name ?? 'Petugas #'.$officerId,
            'active_tasks' => (int) $assignment->getAttribute('active_tasks'),
        ];
    }

    /**
     * Map an aggregated SlaLog row to an officer evaluation array.
     *
     * @return array{
     *     officer_id: int,
     *     officer_name: string,
     *     total: int,
     *     met: int,
     *     breached: int,
     *     compliance_rate: float|null,
     *     average_delay_minutes: float|null
     * }
     */
    private function mapOfficerEvaluationRow(SlaLog $slaLog): array
    {
        $met = (int) $slaLog->getAttribute('met_count');
        $breached = (int) $slaLog->getAttribute('breached_count');
        $officerId = (int) $slaLog->officer_id;
        $averageDelayMinutes = $slaLog->getAttribute('average_delay_minutes');

        return [
            'officer_id' => $officerId,
            'officer_name' => $slaLog->officer?->user->name ?? 'Petugas #'.$officerId,
            'total' => (int) $slaLog->getAttribute('total'),
            'met' => $met,
            'breached' => $breached,
            'compliance_rate' => $this->complianceRate($met, $breached),
            'average_delay_minutes' => $averageDelayMinutes === null ? null : round((float) $averageDelayMinutes, 1),
        ];
    }

    /**
     * Compare two officer evaluation rows by descending compliance rate (nulls last), then officer ID.
     *
     * @param  array{officer_id: int, compliance_rate: float|null}  $first
     * @param  array{officer_id: int, compliance_rate: float|null}  $second
     */
    private function compareOfficerEvaluations(array $first, array $second): int
    {
        if ($first['compliance_rate'] === null && $second['compliance_rate'] !== null) {
            return 1;
        }

        if ($second['compliance_rate'] === null && $first['compliance_rate'] !== null) {
            return -1;
        }

        return ($second['compliance_rate'] <=> $first['compliance_rate'])
            ?: ($first['officer_id'] <=> $second['officer_id']);
    }

    /**
     * Calculate compliance percentage for completed outcomes.
     */
    private function complianceRate(int $met, int $breached): ?float
    {
        $completedOutcomes = $met + $breached;

        return $completedOutcomes > 0
            ? round(($met / $completedOutcomes) * 100, 1)
            : null;
    }
}
