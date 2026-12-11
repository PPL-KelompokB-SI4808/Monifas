<?php

namespace App\Services\MonitoringAndAnalytic\SlaMonitoring;

use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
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
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

class SlaMonitoringService
{
    private const ACTIVE_ASSIGNMENT_STATUSES = [
        AssignmentStatus::Assigned,
        AssignmentStatus::Accepted,
        AssignmentStatus::InProgress,
    ];

    private const MONITORED_ASSIGNMENT_STATUSES = [
        AssignmentStatus::Assigned,
        AssignmentStatus::Accepted,
        AssignmentStatus::InProgress,
        AssignmentStatus::Completed,
    ];

    /**
     * Create a new SLA monitoring service.
     */
    public function __construct(protected NotificationService $notificationService) {}

    /**
     * Evaluate the resolution SLA status for an assignment.
     */
    public function evaluateAssignment(
        Assignment $assignment,
        ?CarbonInterface $now = null
    ): ?SlaComplianceStatus {
        $dueAt = $assignment->sla_resolution_due_at;

        if ($assignment->status === AssignmentStatus::Completed) {
            return $assignment->completed_at !== null && $assignment->completed_at->lessThanOrEqualTo($dueAt)
                ? SlaComplianceStatus::Met
                : SlaComplianceStatus::Breached;
        }

        if (! in_array($assignment->status, self::ACTIVE_ASSIGNMENT_STATUSES, true)) {
            return null;
        }

        $currentTime = $now ?? Carbon::now();

        if ($currentTime->greaterThan($dueAt)) {
            return SlaComplianceStatus::Breached;
        }

        $remainingSeconds = $dueAt->getTimestamp() - $currentTime->getTimestamp();
        $createdAtTimestamp = $assignment->created_at?->getTimestamp() ?? $dueAt->getTimestamp();
        $assignmentWindowSeconds = $dueAt->getTimestamp() - $createdAtTimestamp;

        if ($remainingSeconds <= ($assignmentWindowSeconds * 0.25) || $remainingSeconds <= 7200) {
            return SlaComplianceStatus::ApproachingDeadline;
        }

        return SlaComplianceStatus::OnTrack;
    }

    /**
     * Get whole minutes remaining until the assignment's resolution deadline.
     */
    public function remainingMinutes(Assignment $assignment, ?CarbonInterface $now = null): int
    {
        $currentTime = $now ?? Carbon::now();
        $remainingSeconds = $assignment->sla_resolution_due_at->getTimestamp() - $currentTime->getTimestamp();

        return (int) floor($remainingSeconds / 60);
    }

    /**
     * Synchronize SLA logs for active and completed assignments.
     *
     * @return array{created: int, updated: int, new_breaches: int}
     */
    public function syncLogs(?CarbonInterface $now = null): array
    {
        $currentTime = $now ?? Carbon::now();
        $counts = [
            'created' => 0,
            'updated' => 0,
            'new_breaches' => 0,
        ];

        $assignments = Assignment::query()
            ->whereIn('status', self::MONITORED_ASSIGNMENT_STATUSES)
            ->orderBy('id')
            ->lazyById(200);

        foreach ($assignments as $assignment) {
            $result = DB::transaction(function () use ($assignment, $currentTime): ?array {
                $lockedAssignment = Assignment::query()
                    ->lockForUpdate()
                    ->findOrFail($assignment->id);

                $lockedAssignment->load([
                    'report.priority' => static fn (Relation $relation) => $relation->withTrashed(),
                ]);

                $evaluatedStatus = $this->evaluateAssignment($lockedAssignment, $currentTime);

                if ($evaluatedStatus === null) {
                    return null;
                }

                $slaLog = SlaLog::query()
                    ->where('assignment_id', $lockedAssignment->id)
                    ->lockForUpdate()
                    ->first();

                $wasCreated = $slaLog === null;
                $slaLog ??= new SlaLog;

                $wasAlreadyBreached = $slaLog->compliance_status === SlaComplianceStatus::Breached
                    || $slaLog->breach_logged_at !== null;

                if ($wasAlreadyBreached) {
                    $evaluatedStatus = SlaComplianceStatus::Breached;
                }

                $isNewBreach = $evaluatedStatus === SlaComplianceStatus::Breached
                    && $slaLog->breach_logged_at === null;

                $slaLog->fill([
                    'assignment_id' => $lockedAssignment->id,
                    'report_id' => $lockedAssignment->report_id,
                    'officer_id' => $lockedAssignment->officer_id,
                    'priority_level' => $this->resolvePriorityLevel($lockedAssignment),
                    'due_at' => $lockedAssignment->sla_resolution_due_at,
                    'resolved_at' => $lockedAssignment->completed_at,
                    'compliance_status' => $evaluatedStatus,
                    'delay_minutes' => $this->delayMinutes($lockedAssignment, $currentTime),
                ]);

                if ($isNewBreach) {
                    $slaLog->breach_logged_at = $currentTime;
                }

                $slaLog->save();

                if ($isNewBreach) {
                    $this->sendBreachNotifications($lockedAssignment);
                }

                return [
                    'created' => (int) $wasCreated,
                    'updated' => (int) ! $wasCreated,
                    'new_breaches' => (int) $isNewBreach,
                ];
            });

            if ($result === null) {
                continue;
            }

            $counts['created'] += $result['created'];
            $counts['updated'] += $result['updated'];
            $counts['new_breaches'] += $result['new_breaches'];
        }

        return $counts;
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
        $activeAssignments = $this->applyAssignmentFilters(Assignment::query(), $filters)
            ->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)
            ->get(['id', 'status', 'created_at', 'sla_resolution_due_at']);

        $approachingDeadline = 0;
        $overdue = 0;

        foreach ($activeAssignments as $assignment) {
            $status = $this->evaluateAssignment($assignment, $currentTime);

            if ($status === SlaComplianceStatus::ApproachingDeadline) {
                $approachingDeadline++;
            } elseif ($status === SlaComplianceStatus::Breached) {
                $overdue++;
            }
        }

        $logQuery = $this->applyLogFilters(SlaLog::query(), $filters);
        $met = (clone $logQuery)
            ->where('compliance_status', SlaComplianceStatus::Met->value)
            ->count();
        $recordedBreaches = (clone $logQuery)
            ->where('compliance_status', SlaComplianceStatus::Breached->value)
            ->count();
        $decidedAssignments = $met + $recordedBreaches;

        return [
            'active_assignments' => $activeAssignments->count(),
            'approaching_deadline' => $approachingDeadline,
            'overdue' => $overdue,
            'met' => $met,
            'recorded_breaches' => $recordedBreaches,
            'compliance_rate' => $decidedAssignments > 0
                ? round(($met / $decidedAssignments) * 100, 1)
                : null,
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
        $assignments = $this->applyAssignmentFilters(Assignment::query(), $filters)
            ->with(['report.priority', 'report.facility', 'officer.user'])
            ->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)
            ->orderBy('sla_resolution_due_at')
            ->orderBy('id')
            ->get();

        $assignments->each(function (Assignment $assignment) use ($currentTime): void {
            $assignment->setAttribute(
                'sla_compliance_status',
                $this->evaluateAssignment($assignment, $currentTime)
            );
            $assignment->setAttribute(
                'remaining_minutes',
                $this->remainingMinutes($assignment, $currentTime)
            );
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
        return $this->applyAssignmentFilters(Assignment::query(), $filters)
            ->select('officer_id')
            ->selectRaw('COUNT(*) as active_tasks')
            ->with('officer.user')
            ->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)
            ->groupBy('officer_id')
            ->orderByDesc('active_tasks')
            ->orderBy('officer_id')
            ->get()
            ->map(function (Assignment $assignment): array {
                $officerId = (int) $assignment->officer_id;

                return [
                    'officer_id' => $officerId,
                    'officer_name' => $assignment->officer?->user?->name ?? 'Petugas #'.$officerId,
                    'active_tasks' => (int) $assignment->getAttribute('active_tasks'),
                ];
            });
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
        return $this->applyLogFilters(SlaLog::query(), $filters)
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
        $evaluations = $this->applyLogFilters(SlaLog::query(), $filters)
            ->select('officer_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw(
                'SUM(CASE WHEN compliance_status = ? THEN 1 ELSE 0 END) as met_count',
                [SlaComplianceStatus::Met->value]
            )
            ->selectRaw(
                'SUM(CASE WHEN compliance_status = ? THEN 1 ELSE 0 END) as breached_count',
                [SlaComplianceStatus::Breached->value]
            )
            ->selectRaw(
                'AVG(CASE WHEN compliance_status = ? THEN delay_minutes END) as average_delay_minutes',
                [SlaComplianceStatus::Breached->value]
            )
            ->with('officer.user')
            ->groupBy('officer_id')
            ->get()
            ->map(function (SlaLog $slaLog): array {
                $met = (int) $slaLog->getAttribute('met_count');
                $breached = (int) $slaLog->getAttribute('breached_count');
                $officerId = (int) $slaLog->officer_id;
                $averageDelayMinutes = $slaLog->getAttribute('average_delay_minutes');

                return [
                    'officer_id' => $officerId,
                    'officer_name' => $slaLog->officer?->user?->name ?? 'Petugas #'.$officerId,
                    'total' => (int) $slaLog->getAttribute('total'),
                    'met' => $met,
                    'breached' => $breached,
                    'compliance_rate' => $this->complianceRate($met, $breached),
                    'average_delay_minutes' => $averageDelayMinutes === null
                        ? null
                        : round((float) $averageDelayMinutes, 1),
                ];
            });

        return $evaluations
            ->sort(function (array $first, array $second): int {
                $firstRate = $first['compliance_rate'];
                $secondRate = $second['compliance_rate'];

                if ($firstRate === null && $secondRate !== null) {
                    return 1;
                }

                if ($secondRate === null && $firstRate !== null) {
                    return -1;
                }

                return ($secondRate <=> $firstRate)
                    ?: ($first['officer_id'] <=> $second['officer_id']);
            })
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
        return $this->applyLogFilters(SlaLog::query(), $filters)
            ->select('priority_level')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw(
                'SUM(CASE WHEN compliance_status = ? THEN 1 ELSE 0 END) as met_count',
                [SlaComplianceStatus::Met->value]
            )
            ->selectRaw(
                'SUM(CASE WHEN compliance_status = ? THEN 1 ELSE 0 END) as breached_count',
                [SlaComplianceStatus::Breached->value]
            )
            ->groupBy('priority_level')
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
     * Apply filters to assignment queries using the resolution deadline.
     *
     * @param  Builder<Assignment>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Assignment>
     */
    private function applyAssignmentFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['start_date'] ?? null), function (Builder $query) use ($filters): void {
                $query->where(
                    'sla_resolution_due_at',
                    '>=',
                    Carbon::parse((string) $filters['start_date'])->startOfDay()
                );
            })
            ->when(filled($filters['end_date'] ?? null), function (Builder $query) use ($filters): void {
                $query->where(
                    'sla_resolution_due_at',
                    '<=',
                    Carbon::parse((string) $filters['end_date'])->endOfDay()
                );
            })
            ->when(
                filled($filters['officer_id'] ?? null),
                fn (Builder $query) => $query->where('officer_id', $filters['officer_id'])
            )
            ->when(filled($filters['priority_id'] ?? null), function (Builder $query) use ($filters): void {
                $query->whereHas(
                    'report.priority',
                    fn (Builder $priorityQuery) => $priorityQuery->whereKey($filters['priority_id'])
                );
            });
    }

    /**
     * Apply filters to SLA log queries using the stored deadline.
     *
     * @param  Builder<SlaLog>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<SlaLog>
     */
    private function applyLogFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['start_date'] ?? null), function (Builder $query) use ($filters): void {
                $query->where(
                    'due_at',
                    '>=',
                    Carbon::parse((string) $filters['start_date'])->startOfDay()
                );
            })
            ->when(filled($filters['end_date'] ?? null), function (Builder $query) use ($filters): void {
                $query->where(
                    'due_at',
                    '<=',
                    Carbon::parse((string) $filters['end_date'])->endOfDay()
                );
            })
            ->when(
                filled($filters['officer_id'] ?? null),
                fn (Builder $query) => $query->where('officer_id', $filters['officer_id'])
            )
            ->when(filled($filters['priority_id'] ?? null), function (Builder $query) use ($filters): void {
                $query->whereHas(
                    'report.priority',
                    fn (Builder $priorityQuery) => $priorityQuery->whereKey($filters['priority_id'])
                );
            });
    }

    /**
     * Get the snapshot priority level enum value for an assignment.
     */
    private function resolvePriorityLevel(Assignment $assignment): string
    {
        if ($assignment->report_id === null) {
            return 'preventif';
        }

        $priorityLevel = $assignment->report?->priority?->level;

        if ($priorityLevel === null) {
            throw new InvalidArgumentException('Prioritas SLA pada laporan tidak ditemukan.');
        }

        return $priorityLevel->value;
    }

    /**
     * Calculate late minutes relative to the assignment's resolution deadline.
     */
    private function delayMinutes(Assignment $assignment, CarbonInterface $now): int
    {
        $resolvedAt = $assignment->completed_at ?? $now;
        $delaySeconds = $resolvedAt->getTimestamp() - $assignment->sla_resolution_due_at->getTimestamp();

        return max(0, (int) floor($delaySeconds / 60));
    }

    /**
     * Notify the assigned officer and supervisor about a newly recorded breach.
     */
    private function sendBreachNotifications(Assignment $assignment): void
    {
        $officer = MaintenanceOfficer::withTrashed()->find($assignment->officer_id);

        if ($officer === null) {
            throw new InvalidArgumentException('Petugas pada penugasan tidak ditemukan.');
        }

        $subject = $assignment->report?->ticket_number !== null
            ? 'laporan #'.$assignment->report->ticket_number
            : 'tugas pemeliharaan preventif';
        $message = "Tenggat penyelesaian {$subject} telah terlewati.";
        $recipientIds = array_unique([$officer->user_id, $assignment->assigned_by]);
        $actionUrl = Route::has('monitoring-and-analytic.sla-monitoring.index')
            ? route('monitoring-and-analytic.sla-monitoring.index')
            : null;

        foreach ($recipientIds as $recipientId) {
            $this->notificationService->send(
                user: (int) $recipientId,
                type: NotificationType::SlaWarning,
                title: 'Peringatan SLA',
                message: $message,
                actionUrl: $actionUrl,
            );
        }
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
