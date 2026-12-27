<?php

use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\SlaComplianceStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\Notification;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\SlaLog;
use App\Models\User;
use App\Services\MonitoringAndAnalytic\SlaMonitoring\SlaMonitoringService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function makeSlaMonitoringEvaluationAssignment(
    AssignmentStatus $status,
    CarbonInterface $createdAt,
    CarbonInterface $dueAt,
    ?CarbonInterface $completedAt = null
): Assignment {
    $assignment = new Assignment;
    $assignment->status = $status;
    $assignment->created_at = $createdAt;
    $assignment->sla_resolution_due_at = $dueAt;
    $assignment->completed_at = $completedAt;

    return $assignment;
}

function createSlaMonitoringAssignment(
    MaintenanceOfficer $officer,
    User $assignedBy,
    ?Report $report,
    array $attributes = []
): Assignment {
    return Assignment::factory()->create(array_merge([
        'report_id' => $report?->id,
        'officer_id' => $officer->id,
        'assigned_by' => $assignedBy->id,
        'status' => AssignmentStatus::Assigned,
        'created_at' => now()->subDay(),
        'sla_response_due_at' => now()->addHour(),
        'sla_resolution_due_at' => now()->addDay(),
    ], $attributes));
}

it('keeps active assignments on track outside both warning thresholds', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $assignment = makeSlaMonitoringEvaluationAssignment(
        AssignmentStatus::Assigned,
        $now->copy()->subHour(),
        $now->copy()->addDays(7)
    );

    $status = app(SlaMonitoringService::class)->evaluateAssignment($assignment, $now);

    expect($status)->toBe(SlaComplianceStatus::OnTrack);
});

it('warns when the remaining time is within a quarter of the assignment window', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $assignment = makeSlaMonitoringEvaluationAssignment(
        AssignmentStatus::InProgress,
        $now->copy()->subDays(8),
        $now->copy()->addDays(2)
    );

    $status = app(SlaMonitoringService::class)->evaluateAssignment($assignment, $now);

    expect($status)->toBe(SlaComplianceStatus::ApproachingDeadline);
});

it('warns when the resolution deadline is within two hours', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $assignment = makeSlaMonitoringEvaluationAssignment(
        AssignmentStatus::Accepted,
        $now->copy()->subDays(30),
        $now->copy()->addHour()
    );

    $status = app(SlaMonitoringService::class)->evaluateAssignment($assignment, $now);

    expect($status)->toBe(SlaComplianceStatus::ApproachingDeadline);
});

it('marks active assignments past their deadline as breached', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $assignment = makeSlaMonitoringEvaluationAssignment(
        AssignmentStatus::InProgress,
        $now->copy()->subDays(2),
        $now->copy()->subMinute()
    );

    $status = app(SlaMonitoringService::class)->evaluateAssignment($assignment, $now);

    expect($status)->toBe(SlaComplianceStatus::Breached);
});

it('marks a completed assignment as met when completed at its deadline', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $dueAt = $now->copy()->subHour();
    $assignment = makeSlaMonitoringEvaluationAssignment(
        AssignmentStatus::Completed,
        $now->copy()->subDays(2),
        $dueAt,
        $dueAt
    );

    $status = app(SlaMonitoringService::class)->evaluateAssignment($assignment, $now);

    expect($status)->toBe(SlaComplianceStatus::Met);
});

it('marks a completed assignment as breached when completed after its deadline', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $dueAt = $now->copy()->subHour();
    $assignment = makeSlaMonitoringEvaluationAssignment(
        AssignmentStatus::Completed,
        $now->copy()->subDays(2),
        $dueAt,
        $dueAt->copy()->addSecond()
    );

    $status = app(SlaMonitoringService::class)->evaluateAssignment($assignment, $now);

    expect($status)->toBe(SlaComplianceStatus::Breached);
});

it('ignores assignments outside monitored statuses', function (AssignmentStatus $status): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $assignment = makeSlaMonitoringEvaluationAssignment(
        $status,
        $now->copy()->subDays(2),
        $now->copy()->subMinute()
    );

    expect(app(SlaMonitoringService::class)->evaluateAssignment($assignment, $now))->toBeNull();
})->with([
    'rejected by officer' => [AssignmentStatus::RejectedByOfficer],
    'reassigned' => [AssignmentStatus::Reassigned],
    'cancelled' => [AssignmentStatus::Cancelled],
]);

it('returns a negative remaining time when the deadline has passed', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $assignment = makeSlaMonitoringEvaluationAssignment(
        AssignmentStatus::Assigned,
        $now->copy()->subDays(2),
        $now->copy()->subMinutes(75)
    );

    $remainingMinutes = app(SlaMonitoringService::class)->remainingMinutes($assignment, $now);

    expect($remainingMinutes)->toBe(-75);
});

it('creates SLA logs and sends each first-breach notification only once', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $officerUser = User::factory()->withRole(UserRole::Technician)->create();
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $officerUser->id]);
    $preventiveOfficer = MaintenanceOfficer::factory()->create();
    $priority = ReportPriority::factory()->high()->create(['name' => 'Prioritas SLA']);
    $report = Report::factory()->assigned($supervisor)->create(['priority_id' => $priority->id]);

    $overdueAssignment = createSlaMonitoringAssignment($officer, $supervisor, $report, [
        'status' => AssignmentStatus::InProgress,
        'sla_resolution_due_at' => $now->copy()->subHour(),
    ]);
    $preventiveAssignment = createSlaMonitoringAssignment($preventiveOfficer, $supervisor, null, [
        'sla_resolution_due_at' => $now->copy()->addDay(),
    ]);
    $cancelledAssignment = Assignment::factory()->cancelled()->create([
        'assigned_by' => $supervisor->id,
        'sla_resolution_due_at' => $now->copy()->subDays(2),
    ]);
    $rejectedAssignment = Assignment::factory()->create([
        'status' => AssignmentStatus::RejectedByOfficer,
        'assigned_by' => $supervisor->id,
        'sla_resolution_due_at' => $now->copy()->subDays(2),
    ]);
    $untouchedLog = SlaLog::factory()->create([
        'assignment_id' => $cancelledAssignment->id,
        'compliance_status' => SlaComplianceStatus::OnTrack,
    ]);

    $service = app(SlaMonitoringService::class);
    $firstSync = $service->syncLogs($now);
    $breachLog = SlaLog::query()->where('assignment_id', $overdueAssignment->id)->firstOrFail();
    $preventiveLog = SlaLog::query()->where('assignment_id', $preventiveAssignment->id)->firstOrFail();
    $breachNotifications = Notification::query()
        ->where('type', NotificationType::SlaWarning->value)
        ->get();

    expect($firstSync)->toBe(['created' => 2, 'updated' => 0, 'new_breaches' => 1])
        ->and($breachLog->priority_level)->toBe($priority->level->value)
        ->and($breachLog->compliance_status)->toBe(SlaComplianceStatus::Breached)
        ->and($breachLog->breach_logged_at?->equalTo($now))->toBeTrue()
        ->and($preventiveLog->priority_level)->toBe('preventif')
        ->and($preventiveLog->compliance_status)->toBe(SlaComplianceStatus::OnTrack)
        ->and($breachNotifications)->toHaveCount(2);

    expect($breachNotifications->pluck('user_id')->map(fn ($userId): int => (int) $userId)->all())
        ->toEqualCanonicalizing([$officerUser->id, $supervisor->id]);

    $secondSync = $service->syncLogs($now);

    expect($secondSync)->toBe(['created' => 0, 'updated' => 2, 'new_breaches' => 0])
        ->and(Notification::query()->where('type', NotificationType::SlaWarning->value)->count())->toBe(2);

    $overdueAssignment->update([
        'status' => AssignmentStatus::Completed,
        'completed_at' => $now->copy()->subMinutes(30),
    ]);
    $thirdSync = $service->syncLogs($now);
    $breachLog->refresh();

    expect($thirdSync)->toBe(['created' => 0, 'updated' => 2, 'new_breaches' => 0])
        ->and($breachLog->compliance_status)->toBe(SlaComplianceStatus::Breached)
        ->and($breachLog->resolved_at?->equalTo($now->copy()->subMinutes(30)))->toBeTrue()
        ->and($breachLog->delay_minutes)->toBe(30)
        ->and(Notification::query()->where('type', NotificationType::SlaWarning->value)->count())->toBe(2);

    $this->assertModelExists($untouchedLog);
    $this->assertDatabaseMissing('sla_logs', ['assignment_id' => $rejectedAssignment->id]);
    expect(SlaLog::query()->count())->toBe(3);
});

it('calculates the compliance rate to one decimal place and returns zero without outcomes', function (): void {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $officer = MaintenanceOfficer::factory()->create();
    $priority = ReportPriority::factory()->medium()->create();
    $report = Report::factory()->create(['priority_id' => $priority->id]);

    $metAssignment = createSlaMonitoringAssignment($officer, $supervisor, $report, [
        'status' => AssignmentStatus::Completed,
    ]);
    SlaLog::factory()->met()->create(['assignment_id' => $metAssignment->id]);

    foreach (range(1, 2) as $index) {
        $breachedAssignment = createSlaMonitoringAssignment($officer, $supervisor, $report, [
            'status' => AssignmentStatus::Completed,
        ]);
        SlaLog::factory()->breached()->create([
            'assignment_id' => $breachedAssignment->id,
            'delay_minutes' => $index * 10,
        ]);
    }

    $summary = app(SlaMonitoringService::class)->getComplianceSummary();

    expect($summary['met'])->toBe(1)
        ->and($summary['recorded_breaches'])->toBe(2)
        ->and($summary['compliance_rate'])->toBe(33.3);
});

it('returns a zero compliance rate when no completed outcomes exist', function (): void {
    $summary = app(SlaMonitoringService::class)->getComplianceSummary();

    expect($summary['compliance_rate'])->toBeNull();
});

it('aggregates compliance outcomes per officer and priority', function (): void {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $officerOne = MaintenanceOfficer::factory()->create();
    $officerTwo = MaintenanceOfficer::factory()->create();
    $highPriority = ReportPriority::factory()->high()->create();
    $lowPriority = ReportPriority::factory()->low()->create();

    $createOutcome = function (
        MaintenanceOfficer $officer,
        ReportPriority $priority,
        bool $met,
        int $delayMinutes = 0
    ) use ($supervisor): void {
        $report = Report::factory()->create(['priority_id' => $priority->id]);
        $assignment = createSlaMonitoringAssignment($officer, $supervisor, $report, [
            'status' => AssignmentStatus::Completed,
        ]);

        $factory = SlaLog::factory();

        if ($met) {
            $factory->met()->create(['assignment_id' => $assignment->id]);

            return;
        }

        $factory->breached()->create([
            'assignment_id' => $assignment->id,
            'delay_minutes' => $delayMinutes,
        ]);
    };

    $createOutcome($officerOne, $highPriority, true);
    $createOutcome($officerOne, $highPriority, false, 60);
    $createOutcome($officerOne, $lowPriority, true);
    $createOutcome($officerTwo, $lowPriority, false, 90);

    $evaluations = app(SlaMonitoringService::class)->getOfficerEvaluation();
    $priorityBreakdown = app(SlaMonitoringService::class)->getPriorityBreakdown();
    $officerOneEvaluation = $evaluations->firstWhere('officer_id', $officerOne->id);
    $officerTwoEvaluation = $evaluations->firstWhere('officer_id', $officerTwo->id);
    $highBreakdown = $priorityBreakdown->firstWhere('priority_level', $highPriority->name);
    $lowBreakdown = $priorityBreakdown->firstWhere('priority_level', $lowPriority->name);

    expect($officerOneEvaluation)->toMatchArray([
        'total' => 3,
        'met' => 2,
        'breached' => 1,
        'compliance_rate' => 66.7,
        'average_delay_minutes' => 60.0,
    ])->and($officerTwoEvaluation)->toMatchArray([
        'total' => 1,
        'met' => 0,
        'breached' => 1,
        'compliance_rate' => 0.0,
        'average_delay_minutes' => 90.0,
    ])->and($highBreakdown)->toMatchArray([
        'total' => 2,
        'met' => 1,
        'breached' => 1,
        'compliance_rate' => 50.0,
    ])->and($lowBreakdown)->toMatchArray([
        'total' => 2,
        'met' => 1,
        'breached' => 1,
        'compliance_rate' => 50.0,
    ]);
});

it('returns a null average delay for officers without breached logs', function (): void {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $officer = MaintenanceOfficer::factory()->create();
    $priority = ReportPriority::factory()->medium()->create();
    $report = Report::factory()->create(['priority_id' => $priority->id]);
    $assignment = createSlaMonitoringAssignment($officer, $supervisor, $report, [
        'status' => AssignmentStatus::Completed,
    ]);
    SlaLog::factory()->met()->create(['assignment_id' => $assignment->id]);

    $evaluation = app(SlaMonitoringService::class)->getOfficerEvaluation()->sole();

    expect($evaluation['breached'])->toBe(0)
        ->and($evaluation['average_delay_minutes'])->toBeNull();
});

it('filters active assignments and SLA logs by officer, priority, and deadline range', function (): void {
    $now = Carbon::parse('2026-11-28 10:00:00');
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $officerOne = MaintenanceOfficer::factory()->create();
    $officerTwo = MaintenanceOfficer::factory()->create();
    $highPriority = ReportPriority::factory()->high()->create();
    $lowPriority = ReportPriority::factory()->low()->create();

    $matchingReport = Report::factory()->create(['priority_id' => $highPriority->id]);
    $otherOfficerReport = Report::factory()->create(['priority_id' => $highPriority->id]);
    $otherPriorityReport = Report::factory()->create(['priority_id' => $lowPriority->id]);
    $outsideRangeReport = Report::factory()->create(['priority_id' => $highPriority->id]);

    $matchingAssignment = createSlaMonitoringAssignment($officerOne, $supervisor, $matchingReport, [
        'sla_resolution_due_at' => Carbon::parse('2026-11-28 14:00:00'),
    ]);
    $otherOfficerAssignment = createSlaMonitoringAssignment($officerTwo, $supervisor, $otherOfficerReport, [
        'sla_resolution_due_at' => Carbon::parse('2026-11-28 14:00:00'),
    ]);
    $otherPriorityAssignment = createSlaMonitoringAssignment($officerOne, $supervisor, $otherPriorityReport, [
        'sla_resolution_due_at' => Carbon::parse('2026-11-28 14:00:00'),
    ]);
    $outsideRangeAssignment = createSlaMonitoringAssignment($officerOne, $supervisor, $outsideRangeReport, [
        'sla_resolution_due_at' => Carbon::parse('2026-11-27 14:00:00'),
    ]);

    SlaLog::factory()->breached()->create(['assignment_id' => $matchingAssignment->id]);
    SlaLog::factory()->met()->create(['assignment_id' => $otherOfficerAssignment->id]);
    SlaLog::factory()->met()->create(['assignment_id' => $otherPriorityAssignment->id]);
    SlaLog::factory()->met()->create(['assignment_id' => $outsideRangeAssignment->id]);

    $filters = [
        'officer_id' => $officerOne->id,
        'priority_id' => $highPriority->id,
        'start_date' => '2026-11-28',
        'end_date' => '2026-11-29',
    ];
    $service = app(SlaMonitoringService::class);

    $activeAssignments = $service->getActiveAssignments($filters, $now);
    $summary = $service->getComplianceSummary($filters, $now);
    $officerEvaluation = $service->getOfficerEvaluation($filters);
    $priorityBreakdown = $service->getPriorityBreakdown($filters);
    $breachLogs = $service->paginateBreachLogs($filters);

    expect($activeAssignments)->toHaveCount(1)
        ->and($activeAssignments->first()->id)->toBe($matchingAssignment->id)
        ->and($summary['active_assignments'])->toBe(1)
        ->and($summary['recorded_breaches'])->toBe(1)
        ->and($officerEvaluation)->toHaveCount(1)
        ->and($officerEvaluation->first()['total'])->toBe(1)
        ->and($priorityBreakdown)->toHaveCount(1)
        ->and($priorityBreakdown->first()['total'])->toBe(1)
        ->and($breachLogs->total())->toBe(1)
        ->and($breachLogs->first()->assignment_id)->toBe($matchingAssignment->id);
});
