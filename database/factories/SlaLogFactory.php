<?php

namespace Database\Factories;

use App\Enums\SlaComplianceStatus;
use App\Models\Assignment;
use App\Models\SlaLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlaLog>
 */
class SlaLogFactory extends Factory
{
    protected $model = SlaLog::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'report_id' => null,
            'officer_id' => null,
            'priority_level' => 'preventif',
            'due_at' => now()->addDay(),
            'resolved_at' => null,
            'compliance_status' => SlaComplianceStatus::OnTrack,
            'delay_minutes' => 0,
            'breach_logged_at' => null,
        ];
    }

    /**
     * Populate snapshot fields from the assignment being audited.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (SlaLog $slaLog): void {
            $assignment = Assignment::query()
                ->with('report.priority')
                ->findOrFail($slaLog->assignment_id);

            $slaLog->report_id = $assignment->report_id;
            $slaLog->officer_id = $assignment->officer_id;
            $slaLog->priority_level = $assignment->report?->priority?->name ?? 'preventif';
            $slaLog->due_at = $assignment->sla_resolution_due_at;
        });
    }

    /**
     * Indicate that the assignment breached its SLA.
     */
    public function breached(): static
    {
        return $this->state(fn () => [
            'compliance_status' => SlaComplianceStatus::Breached,
            'delay_minutes' => fake()->numberBetween(1, 1440),
            'breach_logged_at' => now(),
        ]);
    }

    /**
     * Indicate that the assignment met its SLA.
     */
    public function met(): static
    {
        return $this->state(fn () => [
            'compliance_status' => SlaComplianceStatus::Met,
            'delay_minutes' => 0,
            'breach_logged_at' => null,
        ])->afterMaking(function (SlaLog $slaLog): void {
            $slaLog->resolved_at = $slaLog->due_at->copy()->subMinute();
        });
    }
}
