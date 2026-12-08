<?php

namespace App\Models;

use App\Enums\SlaComplianceStatus;
use Carbon\Carbon;
use Database\Factories\SlaLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property SlaComplianceStatus $compliance_status
 * @property Carbon $due_at
 * @property Carbon|null $resolved_at
 * @property Carbon|null $breach_logged_at
 */
#[Fillable([
    'assignment_id',
    'report_id',
    'officer_id',
    'priority_level',
    'due_at',
    'resolved_at',
    'compliance_status',
    'delay_minutes',
    'breach_logged_at',
])]
class SlaLog extends Model
{
    /** @use HasFactory<SlaLogFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority_level' => 'string',
            'compliance_status' => SlaComplianceStatus::class,
            'due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'breach_logged_at' => 'datetime',
            'delay_minutes' => 'integer',
        ];
    }

    /**
     * Assignment audited by this SLA log.
     *
     * @return BelongsTo<Assignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Report associated with the assignment.
     *
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * Maintenance officer assigned to the task.
     *
     * @return BelongsTo<MaintenanceOfficer, $this>
     */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOfficer::class);
    }
}
