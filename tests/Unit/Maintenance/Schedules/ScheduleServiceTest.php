<?php

use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\ScheduleInterval;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\MaintenanceOfficer;
use App\Models\MaintenanceSchedule;
use App\Models\Notification;
use App\Models\User;
use App\Services\Maintenance\Schedules\ScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('schedule intervals calculate dates without mutating their source date', function (
    ScheduleInterval $interval,
    string $sourceDate,
    string $expectedDate,
) {
    $date = Carbon::parse($sourceDate.' 09:30:00');

    $nextDate = $interval->nextDateFrom($date);

    expect($nextDate->toDateString())->toBe($expectedDate);
    expect($date->toDateTimeString())->toBe($sourceDate.' 09:30:00');
})->with([
    'weekly' => [ScheduleInterval::Weekly, '2026-01-31', '2026-02-07'],
    'biweekly' => [ScheduleInterval::BiWeekly, '2026-01-31', '2026-02-14'],
    'monthly in a non-leap year' => [ScheduleInterval::Monthly, '2026-01-31', '2026-02-28'],
    'monthly in a leap year' => [ScheduleInterval::Monthly, '2024-01-31', '2024-02-29'],
    'quarterly' => [ScheduleInterval::Quarterly, '2026-01-31', '2026-04-30'],
    'semiannually' => [ScheduleInterval::SemiAnnually, '2026-01-31', '2026-07-31'],
    'annually' => [ScheduleInterval::Annually, '2026-01-31', '2027-01-31'],
]);

test('a schedule is created with its creator, interval days, and first due date', function () {
    $creator = User::factory()->create();
    $facility = Facility::factory()->create();

    $schedule = app(ScheduleService::class)->createSchedule([
        'facility_id' => $facility->id,
        'title' => 'Quarterly inspection',
        'interval_type' => ScheduleInterval::Quarterly->value,
        'start_date' => '2026-03-12',
    ], $creator);

    expect($schedule->created_by)->toBe($creator->id);
    expect($schedule->interval_days)->toBe(90);
    expect($schedule->next_due_date->toDateString())->toBe('2026-03-12');
    $this->assertModelExists($schedule);
});

test('the next due date advances through missed cycles until it is after completion', function () {
    $schedule = MaintenanceSchedule::factory()->create([
        'interval_type' => ScheduleInterval::Monthly,
        'start_date' => '2026-01-10',
        'next_due_date' => '2026-01-10',
    ]);

    $nextDueDate = app(ScheduleService::class)->calculateNextDueDate(
        $schedule,
        Carbon::parse('2026-04-20 12:00:00'),
    );

    expect($nextDueDate->toDateString())->toBe('2026-05-10');
});

test('completing a schedule records the completion and advances its due date', function () {
    $schedule = MaintenanceSchedule::factory()->create([
        'interval_type' => ScheduleInterval::Monthly,
        'start_date' => '2026-03-10',
        'next_due_date' => '2026-03-10',
    ]);
    $completedAt = Carbon::parse('2026-03-15 14:30:00');

    $completedSchedule = app(ScheduleService::class)->markCompleted($schedule, $completedAt);

    expect($completedSchedule->last_completed_at->toDateTimeString())->toBe('2026-03-15 14:30:00');
    expect($completedSchedule->next_due_date->toDateString())->toBe('2026-04-10');
});

test('a schedule is deactivated without advancing its due date when the next cycle exceeds the end date', function () {
    $schedule = MaintenanceSchedule::factory()->create([
        'interval_type' => ScheduleInterval::Monthly,
        'start_date' => '2026-03-10',
        'next_due_date' => '2026-03-10',
        'end_date' => '2026-04-01',
    ]);

    $completedSchedule = app(ScheduleService::class)->markCompleted(
        $schedule,
        Carbon::parse('2026-03-15 14:30:00'),
    );

    expect($completedSchedule->next_due_date->toDateString())->toBe('2026-03-10');
    expect($completedSchedule->last_completed_at->toDateTimeString())->toBe('2026-03-15 14:30:00');
    expect($completedSchedule->is_active)->toBeFalse();
});

test('upcoming and overdue counts include only active schedules', function () {
    $this->travelTo('2026-06-15 12:00:00');

    MaintenanceSchedule::factory()->create(['next_due_date' => '2026-06-16']);
    MaintenanceSchedule::factory()->inactive()->create(['next_due_date' => '2026-06-16']);
    MaintenanceSchedule::factory()->create(['next_due_date' => '2026-06-14']);
    MaintenanceSchedule::factory()->inactive()->create(['next_due_date' => '2026-06-14']);
    MaintenanceSchedule::factory()->create(['next_due_date' => '2026-06-23']);

    $service = app(ScheduleService::class);

    expect($service->countUpcoming())->toBe(1);
    expect($service->countOverdue())->toBe(1);
});

test('a schedule is assigned to an officer and a new assignment notification is sent', function () {
    $this->travelTo('2026-06-15 10:00:00');
    $schedule = MaintenanceSchedule::factory()->create([
        'next_due_date' => '2026-06-17',
    ]);
    $officer = MaintenanceOfficer::factory()->create();
    $assignedBy = User::factory()->create();

    $assignment = app(ScheduleService::class)->assignToOfficer(
        $schedule,
        $officer,
        $assignedBy,
        'Periksa kondisi panel.',
    );

    expect($assignment->report_id)->toBeNull();
    expect($assignment->maintenance_schedule_id)->toBe($schedule->id);
    expect($assignment->officer_id)->toBe($officer->id);
    expect($assignment->status)->toBe(AssignmentStatus::Assigned);
    expect($assignment->sla_response_due_at->toDateTimeString())->toBe('2026-06-16 10:00:00');
    expect($assignment->sla_resolution_due_at->toDateTimeString())->toBe('2026-06-17 23:59:59');
    $this->assertDatabaseHas('notifications', [
        'user_id' => $officer->user_id,
        'type' => NotificationType::NewAssignment->value,
    ]);
    expect(Notification::query()->count())->toBe(1);
});

test('an inactive schedule cannot be assigned', function () {
    $schedule = MaintenanceSchedule::factory()->inactive()->create();
    $officer = MaintenanceOfficer::factory()->create();
    $assignedBy = User::factory()->create();

    expect(fn () => app(ScheduleService::class)->assignToOfficer($schedule, $officer, $assignedBy))
        ->toThrow(InvalidArgumentException::class, 'Jadwal pemeliharaan tidak aktif dan tidak dapat ditugaskan.');

    expect(Assignment::query()->count())->toBe(0);
    expect(Notification::query()->count())->toBe(0);
});

test('an inactive officer cannot receive a schedule assignment', function () {
    $schedule = MaintenanceSchedule::factory()->create();
    $officer = MaintenanceOfficer::factory()->inactive()->create();
    $assignedBy = User::factory()->create();

    expect(fn () => app(ScheduleService::class)->assignToOfficer($schedule, $officer, $assignedBy))
        ->toThrow(InvalidArgumentException::class, 'Petugas yang dipilih tidak aktif dan tidak dapat menerima penugasan.');

    expect(Assignment::query()->count())->toBe(0);
    expect(Notification::query()->count())->toBe(0);
});

test('a schedule with an active assignment cannot be assigned again', function () {
    $schedule = MaintenanceSchedule::factory()->create();
    $officer = MaintenanceOfficer::factory()->create();
    $assignedBy = User::factory()->create();
    Assignment::factory()->create([
        'report_id' => null,
        'maintenance_schedule_id' => $schedule->id,
        'officer_id' => $officer->id,
        'assigned_by' => $assignedBy->id,
        'status' => AssignmentStatus::InProgress,
    ]);

    expect(fn () => app(ScheduleService::class)->assignToOfficer($schedule, $officer, $assignedBy))
        ->toThrow(InvalidArgumentException::class, 'Jadwal pemeliharaan masih memiliki penugasan aktif.');

    expect(Assignment::query()->count())->toBe(1);
    expect(Notification::query()->count())->toBe(0);
});

test('a schedule without assignments is soft deleted', function () {
    $schedule = MaintenanceSchedule::factory()->create();

    $result = app(ScheduleService::class)->deleteOrDeactivate($schedule);

    expect($result)->toBe('deleted');
    $this->assertSoftDeleted('maintenance_schedules', ['id' => $schedule->id]);
});

test('a schedule with assignment history is deactivated instead of deleted', function () {
    $schedule = MaintenanceSchedule::factory()->create();
    Assignment::factory()->create([
        'report_id' => null,
        'maintenance_schedule_id' => $schedule->id,
        'status' => AssignmentStatus::Completed,
    ]);

    $result = app(ScheduleService::class)->deleteOrDeactivate($schedule);

    expect($result)->toBe('deactivated');
    expect($schedule->fresh()->is_active)->toBeFalse();
    $this->assertModelExists($schedule);
});
