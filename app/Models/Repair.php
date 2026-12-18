<?php

namespace App\Models;

use App\Enums\FacilityCondition;
use App\Enums\RepairExecutionStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $assignment_id
 * @property int|null $report_id
 * @property int $facility_id
 * @property int $officer_id
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property string $technical_action
 * @property string|null $repair_result
 * @property FacilityCondition $resulting_facility_condition
 * @property RepairExecutionStatus $status
 */
class Repair extends Model
{
    protected $fillable = [
        'assignment_id',
        'report_id',
        'facility_id',
        'officer_id',
        'started_at',
        'ended_at',
        'technical_action',
        'repair_result',
        'resulting_facility_condition',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'resulting_facility_condition' => FacilityCondition::class,
            'status' => RepairExecutionStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Assignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * @return BelongsTo<MaintenanceOfficer, $this>
     */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOfficer::class, 'officer_id');
    }

    /**
     * @return HasMany<RepairMaterial, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(RepairMaterial::class);
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class);
    }

    /**
     * @return HasOne<RepairCost, $this>
     */
    public function repairCost(): HasOne
    {
        return $this->hasOne(RepairCost::class);
    }

    public function isCompleteForClosure(): bool
    {
        return $this->status === RepairExecutionStatus::Completed
            && $this->ended_at !== null
            && filled($this->repair_result);
    }

    /**
     * Determine whether this repair originated from preventive maintenance.
     */
    public function isPreventive(): bool
    {
        return $this->report_id === null
            || ($this->assignment !== null && $this->assignment->maintenance_schedule_id !== null);
    }

    /**
     * Calculate the total cost of materials recorded for this repair.
     */
    public function materialTotalCost(): float
    {
        return (float) $this->materials->sum('subtotal');
    }

    /**
     * Calculate elapsed duration in hours when the repair has ended.
     */
    public function durationHours(): ?float
    {
        if ($this->ended_at === null) {
            return null;
        }

        return max(0.0, $this->started_at->diffInMinutes($this->ended_at) / 60);
    }

    /**
     * Format used materials into a single readable summary string.
     */
    public function formatMaterialsSummary(): string
    {
        $summary = $this->materials
            ->map(fn (RepairMaterial $material): string => "{$material->material_name} ({$material->quantity} {$material->unit})")
            ->implode('; ');

        return $summary !== '' ? $summary : '-';
    }

    /**
     * Transform this repair into a flat row for maintenance report CSV exports.
     *
     * @return list<string>
     */
    public function toMaintenanceReportRow(): array
    {
        $facility = $this->facility;

        return [
            'REP-'.$this->id,
            $this->started_at->format('Y-m-d H:i'),
            $this->ended_at !== null ? $this->ended_at->format('Y-m-d H:i') : '-',
            $facility !== null ? $facility->name : '-',
            $facility?->location->name ?? '-',
            $facility?->building->name ?? '-',
            $this->isPreventive() ? 'Preventive Maintenance' : 'Reaktif / Darurat',
            $this->report?->damageCategory->name ?? '-',
            $this->officer?->user->name ?? '-',
            $this->status->value,
            number_format($this->materialTotalCost(), 2, '.', ''),
            $this->formatMaterialsSummary(),
            $this->technical_action,
        ];
    }
}
