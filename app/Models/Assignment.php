<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use App\Enums\SlaComplianceStatus;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\AssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

/**
 * @property AssignmentStatus $status
 * @property Carbon $sla_response_due_at
 * @property Carbon $sla_resolution_due_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 */
#[Fillable([
    'report_id',
    'maintenance_schedule_id',
    'officer_id',
    'assigned_by',
    'status',
    'sla_response_due_at',
    'sla_resolution_due_at',
    'accepted_at',
    'started_at',
    'completed_at',
    'rejection_or_cancel_reason',
    'instruction_notes',
])]
class Assignment extends Model
{
    /** @use HasFactory<AssignmentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AssignmentStatus::class,
            'sla_response_due_at' => 'datetime',
            'sla_resolution_due_at' => 'datetime',
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Report associated with this assignment.
     *
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * Maintenance officer assigned to the report.
     *
     * @return BelongsTo<MaintenanceOfficer, $this>
     */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOfficer::class, 'officer_id');
    }

    /**
     * User who created this assignment.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Repair associated with this assignment.
     *
     * @return HasOne<Repair, $this>
     */
    public function repair(): HasOne
    {
        return $this->hasOne(Repair::class, 'assignment_id');
    }

    /**
     * Maintenance schedule associated with this assignment.
     *
     * @return BelongsTo<MaintenanceSchedule, $this>
     */
    public function maintenanceSchedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'maintenance_schedule_id');
    }

    /**
     * SLA audit log associated with this assignment.
     *
     * @return HasOne<SlaLog, $this>
     */
    public function slaLog(): HasOne
    {
        return $this->hasOne(SlaLog::class, 'assignment_id');
    }

    /**
     * Evaluate this assignment's resolution SLA compliance status.
     */
    public function evaluateSlaStatus(?CarbonInterface $now = null): ?SlaComplianceStatus
    {
        $dueAt = $this->sla_resolution_due_at;

        if ($this->status === AssignmentStatus::Completed) {
            return $this->completed_at !== null && $this->completed_at->lessThanOrEqualTo($dueAt)
                ? SlaComplianceStatus::Met
                : SlaComplianceStatus::Breached;
        }

        if (! $this->isActiveForSla()) {
            return null;
        }

        $currentTime = $now ?? Carbon::now();

        if ($currentTime->greaterThan($dueAt)) {
            return SlaComplianceStatus::Breached;
        }

        $remainingSeconds = $dueAt->getTimestamp() - $currentTime->getTimestamp();
        $createdAtTimestamp = $this->created_at?->getTimestamp() ?? $dueAt->getTimestamp();
        $windowSeconds = $dueAt->getTimestamp() - $createdAtTimestamp;

        if ($remainingSeconds <= ($windowSeconds * 0.25) || $remainingSeconds <= 7200) {
            return SlaComplianceStatus::ApproachingDeadline;
        }

        return SlaComplianceStatus::OnTrack;
    }

    /**
     * Determine whether the assignment is currently active for SLA tracking.
     */
    public function isActiveForSla(): bool
    {
        return in_array($this->status, [
            AssignmentStatus::Assigned,
            AssignmentStatus::Accepted,
            AssignmentStatus::InProgress,
        ], true);
    }

    /**
     * Calculate whole minutes remaining until the resolution deadline.
     */
    public function slaRemainingMinutes(?CarbonInterface $now = null): int
    {
        $currentTime = $now ?? Carbon::now();
        $remainingSeconds = $this->sla_resolution_due_at->getTimestamp() - $currentTime->getTimestamp();

        return (int) floor($remainingSeconds / 60);
    }

    /**
     * Calculate overdue minutes relative to the resolution deadline.
     */
    public function slaDelayMinutes(CarbonInterface $now): int
    {
        $resolvedAt = $this->completed_at ?? $now;
        $delaySeconds = $resolvedAt->getTimestamp() - $this->sla_resolution_due_at->getTimestamp();

        return max(0, (int) floor($delaySeconds / 60));
    }

    /**
     * Resolve the snapshot priority level string used for SLA logs.
     */
    public function resolveSlaPriorityLevel(): string
    {
        if ($this->report_id === null) {
            return 'preventif';
        }

        $priorityLevel = $this->report?->priority?->level;

        if ($priorityLevel === null) {
            throw new InvalidArgumentException('Prioritas SLA pada laporan tidak ditemukan.');
        }

        return $priorityLevel->value;
    }
}
