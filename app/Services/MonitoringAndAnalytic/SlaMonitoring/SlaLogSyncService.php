<?php

namespace App\Services\MonitoringAndAnalytic\SlaMonitoring;

use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\SlaComplianceStatus;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\SlaLog;
use App\Services\UsersAndAccess\Users\NotificationService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

class SlaLogSyncService
{
    private const MONITORED_ASSIGNMENT_STATUSES = [
        AssignmentStatus::Assigned,
        AssignmentStatus::Accepted,
        AssignmentStatus::InProgress,
        AssignmentStatus::Completed,
    ];

    public function __construct(protected NotificationService $notificationService) {}

    /**
     * Synchronize SLA logs for active and completed assignments.
     *
     * @return array{created: int, updated: int, new_breaches: int}
     */
    public function syncLogs(?CarbonInterface $now = null): array
    {
        $currentTime = $now ?? Carbon::now();
        $counts = ['created' => 0, 'updated' => 0, 'new_breaches' => 0];

        $assignments = Assignment::query()
            ->whereIn('status', self::MONITORED_ASSIGNMENT_STATUSES)
            ->orderBy('id')
            ->lazyById(200);

        foreach ($assignments as $assignment) {
            $result = $this->syncSingleAssignment($assignment->id, $currentTime);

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
     * Lock, evaluate, and persist the SLA log for a single assignment.
     *
     * @return array{created: int, updated: int, new_breaches: int}|null
     */
    private function syncSingleAssignment(int $assignmentId, CarbonInterface $currentTime): ?array
    {
        return DB::transaction(function () use ($assignmentId, $currentTime): ?array {
            $lockedAssignment = Assignment::query()
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            $lockedAssignment->load([
                'report.priority' => static fn (Relation $relation) => $relation->withTrashed(),
            ]);

            $evaluatedStatus = $lockedAssignment->evaluateSlaStatus($currentTime);

            if ($evaluatedStatus === null) {
                return null;
            }

            return $this->upsertSlaLog($lockedAssignment, $evaluatedStatus, $currentTime);
        });
    }

    /**
     * Create or update the locked SLA log record and dispatch breach alerts when needed.
     *
     * @return array{created: int, updated: int, new_breaches: int}
     */
    private function upsertSlaLog(
        Assignment $assignment,
        SlaComplianceStatus $evaluatedStatus,
        CarbonInterface $currentTime
    ): array {
        $slaLog = SlaLog::query()
            ->where('assignment_id', $assignment->id)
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
            'assignment_id' => $assignment->id,
            'report_id' => $assignment->report_id,
            'officer_id' => $assignment->officer_id,
            'priority_level' => $assignment->resolveSlaPriorityLevel(),
            'due_at' => $assignment->sla_resolution_due_at,
            'resolved_at' => $assignment->completed_at,
            'compliance_status' => $evaluatedStatus,
            'delay_minutes' => $assignment->slaDelayMinutes($currentTime),
        ]);

        if ($isNewBreach) {
            $slaLog->breach_logged_at = Carbon::instance($currentTime);
        }

        $slaLog->save();

        if ($isNewBreach) {
            $this->sendBreachNotifications($assignment);
        }

        return [
            'created' => (int) $wasCreated,
            'updated' => (int) ! $wasCreated,
            'new_breaches' => (int) $isNewBreach,
        ];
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
}
