<?php

use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\Notification;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\SlaLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

afterEach(function (): void {
    $this->travelBack();
});

it('syncs overdue assignments and reports new breaches only once', function (): void {
    $now = Carbon::parse('2026-11-30 12:00:00');
    $this->travelTo($now);

    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $technician->id]);
    $priority = ReportPriority::factory()->high()->create(['name' => 'Prioritas Uji']);
    $report = Report::factory()->assigned($supervisor)->create(['priority_id' => $priority->id]);
    $assignment = Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => AssignmentStatus::Assigned,
        'created_at' => $now->copy()->subDays(2),
        'sla_response_due_at' => $now->copy()->subDays(2)->addHour(),
        'sla_resolution_due_at' => $now->copy()->subMinutes(30),
    ]);

    $this->artisan('sla:sync')
        ->expectsOutput('Log dibuat: 1; diperbarui: 0; pelanggaran baru: 1.')
        ->assertExitCode(0);

    $slaLog = SlaLog::query()->where('assignment_id', $assignment->id)->firstOrFail();
    $this->assertModelExists($slaLog);
    expect(Notification::query()->where('type', NotificationType::SlaWarning->value)->count())->toBe(2);

    $this->artisan('sla:sync')
        ->expectsOutput('Log dibuat: 0; diperbarui: 1; pelanggaran baru: 0.')
        ->assertExitCode(0);

    expect(SlaLog::query()->count())->toBe(1)
        ->and(Notification::query()->where('type', NotificationType::SlaWarning->value)->count())->toBe(2);
});
