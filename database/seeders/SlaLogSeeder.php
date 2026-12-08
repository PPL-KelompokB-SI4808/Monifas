<?php

namespace Database\Seeders;

use App\Enums\AssignmentStatus;
use App\Enums\PriorityLevel;
use App\Enums\SlaComplianceStatus;
use App\Models\Assignment;
use App\Models\SlaLog;
use Illuminate\Database\Seeder;

class SlaLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $assignments = Assignment::with(['report.priority'])->get();

        foreach ($assignments as $assignment) {
            $dueAt = $assignment->sla_resolution_due_at;
            $priorityLevel = $assignment->report?->priority->level ?? PriorityLevel::Medium;
            $resolvedAt = $assignment->completed_at;
            $now = now();

            if ($assignment->status === AssignmentStatus::Completed && $resolvedAt) {
                $isBreached = $resolvedAt->greaterThan($dueAt);
                $status = $isBreached ? SlaComplianceStatus::Breached : SlaComplianceStatus::Met;
                $delayMinutes = $isBreached ? (int) $dueAt->diffInMinutes($resolvedAt) : 0;
                $breachLoggedAt = $isBreached ? $resolvedAt : null;
            } elseif ($now->greaterThan($dueAt)) {
                $status = SlaComplianceStatus::Breached;
                $delayMinutes = (int) $dueAt->diffInMinutes($now);
                $breachLoggedAt = $dueAt;
            } else {
                $status = SlaComplianceStatus::OnTrack;
                $delayMinutes = 0;
                $breachLoggedAt = null;
            }

            SlaLog::updateOrCreate(
                ['assignment_id' => $assignment->id],
                [
                    'report_id' => $assignment->report_id,
                    'officer_id' => $assignment->officer_id,
                    'priority_level' => $priorityLevel->value,
                    'due_at' => $dueAt,
                    'resolved_at' => $resolvedAt,
                    'compliance_status' => $status->value,
                    'delay_minutes' => $delayMinutes,
                    'breach_logged_at' => $breachLoggedAt,
                ]
            );
        }
    }
}
