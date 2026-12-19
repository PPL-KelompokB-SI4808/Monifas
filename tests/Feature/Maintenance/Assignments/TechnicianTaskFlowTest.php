<?php

use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\ReportStatus;
use App\Enums\ScheduleInterval;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\MaintenanceOfficer;
use App\Models\MaintenanceSchedule;
use App\Models\Repair;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * @return array{
 *     technician: User,
 *     officer: MaintenanceOfficer,
 *     supervisor: User,
 *     reporter: User,
 *     report: Report,
 *     assignment: Assignment
 * }
 */
function makeTechnicianTaskFlowRecords(
    AssignmentStatus $assignmentStatus = AssignmentStatus::Assigned,
    ReportStatus $reportStatus = ReportStatus::Assigned
): array {
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $technician->id]);
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $reporter = User::factory()->create();
    $report = Report::factory()->assigned($supervisor)->create([
        'reporter_id' => $reporter->id,
        'status' => $reportStatus,
    ]);
    $assignment = Assignment::factory()->create([
        'report_id' => $report->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => $assignmentStatus,
        'accepted_at' => $assignmentStatus === AssignmentStatus::Accepted ? now()->subMinutes(5) : null,
        'started_at' => $assignmentStatus === AssignmentStatus::InProgress ? now()->subMinutes(2) : null,
    ]);

    return compact('technician', 'officer', 'supervisor', 'reporter', 'report', 'assignment');
}

/**
 * @return array{
 *     technician: User,
 *     officer: MaintenanceOfficer,
 *     supervisor: User,
 *     facility: Facility,
 *     schedule: MaintenanceSchedule,
 *     assignment: Assignment
 * }
 */
function makePreventiveTechnicianTaskFlowRecords(): array
{
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $officer = MaintenanceOfficer::factory()->create(['user_id' => $technician->id]);
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $facility = Facility::factory()->create();
    $schedule = MaintenanceSchedule::factory()->create([
        'facility_id' => $facility->id,
        'created_by' => $supervisor->id,
        'interval_type' => ScheduleInterval::Monthly,
        'interval_days' => ScheduleInterval::Monthly->days(),
        'start_date' => today(),
        'next_due_date' => today(),
    ]);
    $assignment = Assignment::factory()->create([
        'report_id' => null,
        'maintenance_schedule_id' => $schedule->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
    ]);

    return compact('technician', 'officer', 'supervisor', 'facility', 'schedule', 'assignment');
}

it('redirects guests to login from the My Tasks page', function () {
    $response = $this->get(route('maintenance.assignments.my-tasks.index'));

    $response->assertRedirect(route('login'));
});

it('shows only assignments belonging to the signed-in technician', function () {
    $ownTask = makeTechnicianTaskFlowRecords();
    $otherTask = makeTechnicianTaskFlowRecords();

    $response = $this->withoutVite()
        ->actingAs($ownTask['technician'])
        ->get(route('maintenance.assignments.my-tasks.index'));

    $response->assertOk()
        ->assertSee($ownTask['report']->ticket_number)
        ->assertDontSee($otherTask['report']->ticket_number);
});

it('returns 403 when another technician opens or updates an assignment', function () {
    $task = makeTechnicianTaskFlowRecords();
    $otherTechnician = User::factory()->withRole(UserRole::Technician)->create();

    $this->actingAs($otherTechnician)
        ->get(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertForbidden();

    $this->actingAs($otherTechnician)
        ->post(route('maintenance.assignments.my-tasks.respond', $task['assignment']), [
            'action' => 'accept',
        ])
        ->assertForbidden();

    $this->actingAs($otherTechnician)
        ->patch(route('maintenance.assignments.my-tasks.progress', $task['assignment']), [
            'status' => AssignmentStatus::InProgress->value,
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);
});

it('accepts an assignment and notifies the assigning supervisor', function () {
    $task = makeTechnicianTaskFlowRecords();

    $response = $this->actingAs($task['technician'])
        ->post(route('maintenance.assignments.my-tasks.respond', $task['assignment']), [
            'action' => 'accept',
        ]);

    $response->assertRedirect(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertSessionHas('status', 'Tugas berhasil diterima.');
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Accepted->value,
    ]);
    expect($task['assignment']->fresh()->accepted_at)->not->toBeNull();
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::Assigned->value,
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $task['supervisor']->id,
        'type' => NotificationType::SystemAlert->value,
        'title' => 'Penugasan Diterima',
    ]);
});

it('requires a rejection reason before responding to reject an assignment', function () {
    $task = makeTechnicianTaskFlowRecords();
    $showRoute = route('maintenance.assignments.my-tasks.show', $task['assignment']);

    $response = $this->from($showRoute)
        ->actingAs($task['technician'])
        ->post(route('maintenance.assignments.my-tasks.respond', $task['assignment']), [
            'action' => 'reject',
        ]);

    $response->assertRedirect($showRoute)
        ->assertSessionHasErrors([
            'reason' => 'Alasan penolakan penugasan wajib diisi.',
        ]);
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);
});

it('rejects an assignment with a trimmed reason and returns its report to verified', function () {
    $task = makeTechnicianTaskFlowRecords();

    $response = $this->actingAs($task['technician'])
        ->post(route('maintenance.assignments.my-tasks.respond', $task['assignment']), [
            'action' => 'reject',
            'reason' => '  Tidak sesuai keahlian.  ',
        ]);

    $response->assertRedirect(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertSessionHas('status', 'Tugas berhasil ditolak.');
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::RejectedByOfficer->value,
        'rejection_or_cancel_reason' => 'Tidak sesuai keahlian.',
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::Verified->value,
    ]);
});

it('starts an accepted assignment and moves its report to in progress', function () {
    $task = makeTechnicianTaskFlowRecords(
        AssignmentStatus::Accepted,
        ReportStatus::Assigned,
    );

    $response = $this->actingAs($task['technician'])
        ->patch(route('maintenance.assignments.my-tasks.progress', $task['assignment']), [
            'status' => AssignmentStatus::InProgress->value,
        ]);

    $response->assertRedirect(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertSessionHas('status', 'Tugas berhasil dimulai.');
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::InProgress->value,
    ]);
    expect($task['assignment']->fresh()->started_at)->not->toBeNull();
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::InProgress->value,
    ]);
});

it('does not complete an assignment before repair data exists', function () {
    $task = makeTechnicianTaskFlowRecords(
        AssignmentStatus::InProgress,
        ReportStatus::InProgress,
    );
    $showRoute = route('maintenance.assignments.my-tasks.show', $task['assignment']);

    $response = $this->from($showRoute)
        ->actingAs($task['technician'])
        ->patch(route('maintenance.assignments.my-tasks.progress', $task['assignment']), [
            'status' => AssignmentStatus::Completed->value,
        ]);

    $response->assertRedirect($showRoute)
        ->assertSessionHasErrors([
            'error' => 'Tugas belum bisa diselesaikan karena data pelaksanaan perbaikan belum diisi.',
        ]);
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::InProgress->value,
        'completed_at' => null,
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::InProgress->value,
    ]);
});

it('completes an in-progress assignment after repair data exists and notifies its reporter', function () {
    $task = makeTechnicianTaskFlowRecords(
        AssignmentStatus::InProgress,
        ReportStatus::InProgress,
    );
    Repair::query()->create([
        'assignment_id' => $task['assignment']->id,
        'report_id' => $task['report']->id,
        'facility_id' => $task['report']->facility_id,
        'officer_id' => $task['officer']->id,
        'started_at' => now()->subHour(),
        'technical_action' => 'Mengganti komponen yang rusak.',
    ]);

    $response = $this->actingAs($task['technician'])
        ->patch(route('maintenance.assignments.my-tasks.progress', $task['assignment']), [
            'status' => AssignmentStatus::Completed->value,
        ]);

    $response->assertRedirect(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertSessionHas('status', 'Tugas berhasil diselesaikan.');
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Completed->value,
    ]);
    expect($task['assignment']->fresh()->completed_at)->not->toBeNull();
    $this->assertDatabaseHas('reports', [
        'id' => $task['report']->id,
        'status' => ReportStatus::Completed->value,
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $task['reporter']->id,
        'type' => NotificationType::ReportStatusChanged->value,
        'title' => 'Status Laporan Berubah',
    ]);
});

it('completes preventive work through acceptance and start without repair data and advances the schedule', function () {
    $this->travelTo('2026-06-15 12:00:00');
    $task = makePreventiveTechnicianTaskFlowRecords();

    $acceptResponse = $this->actingAs($task['technician'])
        ->post(route('maintenance.assignments.my-tasks.respond', $task['assignment']), [
            'action' => 'accept',
        ]);

    $acceptResponse->assertRedirect(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertSessionHas('status', 'Tugas berhasil diterima.');
    expect($task['assignment']->fresh()->accepted_at)->not->toBeNull();
    $this->assertDatabaseHas('notifications', [
        'user_id' => $task['supervisor']->id,
        'type' => NotificationType::SystemAlert->value,
        'title' => 'Penugasan Diterima',
    ]);

    $startResponse = $this->actingAs($task['technician'])
        ->patch(route('maintenance.assignments.my-tasks.progress', $task['assignment']), [
            'status' => AssignmentStatus::InProgress->value,
        ]);

    $startResponse->assertRedirect(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertSessionHas('status', 'Tugas berhasil dimulai.');
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::InProgress->value,
    ]);
    expect($task['assignment']->fresh()->started_at)->not->toBeNull();

    $completeResponse = $this->actingAs($task['technician'])
        ->patch(route('maintenance.assignments.my-tasks.progress', $task['assignment']), [
            'status' => AssignmentStatus::Completed->value,
        ]);

    $completeResponse->assertRedirect(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertSessionHas('status', 'Tugas berhasil diselesaikan.');
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'report_id' => null,
        'maintenance_schedule_id' => $task['schedule']->id,
        'status' => AssignmentStatus::Completed->value,
    ]);
    expect($task['assignment']->fresh()->completed_at)->not->toBeNull();
    $this->assertDatabaseMissing('repairs', ['assignment_id' => $task['assignment']->id]);
    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $task['schedule']->id,
        'next_due_date' => '2026-07-15 00:00:00',
        'last_completed_at' => '2026-06-15 12:00:00',
        'is_active' => true,
    ]);
    $this->assertDatabaseCount('notifications', 1);
});

it('rejects a preventive assignment without a report and notifies its assigner', function () {
    $task = makePreventiveTechnicianTaskFlowRecords();

    $response = $this->actingAs($task['technician'])
        ->post(route('maintenance.assignments.my-tasks.respond', $task['assignment']), [
            'action' => 'reject',
            'reason' => 'Perlu penjadwalan ulang.',
        ]);

    $response->assertRedirect(route('maintenance.assignments.my-tasks.show', $task['assignment']))
        ->assertSessionHas('status', 'Tugas berhasil ditolak.');
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'report_id' => null,
        'maintenance_schedule_id' => $task['schedule']->id,
        'status' => AssignmentStatus::RejectedByOfficer->value,
        'rejection_or_cancel_reason' => 'Perlu penjadwalan ulang.',
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $task['supervisor']->id,
        'type' => NotificationType::SystemAlert->value,
        'title' => 'Penugasan Ditolak',
    ]);
    $this->assertDatabaseCount('reports', 0);
});

it('shows preventive schedule details on the task card and task page', function () {
    $task = makePreventiveTechnicianTaskFlowRecords();

    $listResponse = $this->withoutVite()
        ->actingAs($task['technician'])
        ->get(route('maintenance.assignments.my-tasks.index'));

    $listResponse->assertOk()
        ->assertSee('Preventif')
        ->assertSee($task['schedule']->title)
        ->assertSee($task['facility']->name)
        ->assertDontSee('Laporan tidak tersedia');

    $detailResponse = $this->withoutVite()
        ->actingAs($task['technician'])
        ->get(route('maintenance.assignments.my-tasks.show', $task['assignment']));

    $detailResponse->assertOk()
        ->assertSee('Preventif')
        ->assertSee($task['schedule']->title)
        ->assertSee($task['facility']->name)
        ->assertDontSee('Laporan tidak tersedia');
});

it('rejects accepting an assignment that is already in progress', function () {
    $task = makeTechnicianTaskFlowRecords(
        AssignmentStatus::InProgress,
        ReportStatus::InProgress,
    );
    $showRoute = route('maintenance.assignments.my-tasks.show', $task['assignment']);

    $response = $this->from($showRoute)
        ->actingAs($task['technician'])
        ->post(route('maintenance.assignments.my-tasks.respond', $task['assignment']), [
            'action' => 'accept',
        ]);

    $response->assertRedirect($showRoute)
        ->assertSessionHasErrors([
            'error' => 'Hanya penugasan berstatus ditugaskan yang dapat diterima.',
        ]);
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::InProgress->value,
    ]);
});

it('rejects starting an assignment that is still assigned', function () {
    $task = makeTechnicianTaskFlowRecords();
    $showRoute = route('maintenance.assignments.my-tasks.show', $task['assignment']);

    $response = $this->from($showRoute)
        ->actingAs($task['technician'])
        ->patch(route('maintenance.assignments.my-tasks.progress', $task['assignment']), [
            'status' => AssignmentStatus::InProgress->value,
        ]);

    $response->assertRedirect($showRoute)
        ->assertSessionHasErrors([
            'error' => 'Hanya penugasan berstatus diterima yang dapat dimulai.',
        ]);
    $this->assertDatabaseHas('assignments', [
        'id' => $task['assignment']->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);
});
