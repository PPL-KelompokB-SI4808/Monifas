<?php

use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\ScheduleInterval;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\MaintenanceOfficer;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('redirects guests to login from the schedule index', function () {
    $response = $this->get(route('maintenance.schedules.index'));

    $response->assertRedirect('/login');
});

it('forbids technicians from accessing schedule management', function () {
    $technician = User::factory()->withRole(UserRole::Technician)->create();

    $response = $this->actingAs($technician)
        ->get(route('maintenance.schedules.index'));

    $response->assertForbidden();
});

it('redirects guests from the technician schedule page to login', function () {
    $this->get(route('maintenance.schedules.my-schedules.index'))
        ->assertRedirect(route('login'));
});

it('shows only preventive schedules assigned to the signed-in technician', function () {
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $technicianOfficer = MaintenanceOfficer::factory()->create(['user_id' => $technician->id]);
    $otherTechnician = User::factory()->withRole(UserRole::Technician)->create();
    $otherOfficer = MaintenanceOfficer::factory()->create(['user_id' => $otherTechnician->id]);
    $ownFacility = Facility::factory()->create();
    $otherFacility = Facility::factory()->create();
    $ownSchedule = MaintenanceSchedule::factory()->create([
        'facility_id' => $ownFacility->id,
        'title' => 'Technician own monthly check',
        'interval_type' => ScheduleInterval::Monthly,
        'interval_days' => ScheduleInterval::Monthly->days(),
        'next_due_date' => '2026-06-15',
    ]);
    $otherSchedule = MaintenanceSchedule::factory()->create([
        'facility_id' => $otherFacility->id,
        'title' => 'Other technician quarterly check',
        'interval_type' => ScheduleInterval::Quarterly,
        'interval_days' => ScheduleInterval::Quarterly->days(),
        'next_due_date' => '2026-07-15',
    ]);
    $unassignedSchedule = MaintenanceSchedule::factory()->create([
        'title' => 'Not assigned to an officer',
    ]);
    $ownAssignment = Assignment::factory()->create([
        'report_id' => null,
        'maintenance_schedule_id' => $ownSchedule->id,
        'officer_id' => $technicianOfficer->id,
        'status' => AssignmentStatus::Accepted,
    ]);
    $otherAssignment = Assignment::factory()->create([
        'report_id' => null,
        'maintenance_schedule_id' => $otherSchedule->id,
        'officer_id' => $otherOfficer->id,
        'status' => AssignmentStatus::Assigned,
    ]);

    $ownResponse = $this->withoutVite()
        ->actingAs($technician)
        ->get(route('maintenance.schedules.my-schedules.index'));

    $ownResponse->assertOk()
        ->assertSee($ownSchedule->title)
        ->assertSee($ownFacility->name)
        ->assertSee($ownSchedule->interval_type->label())
        ->assertSee($ownSchedule->next_due_date->format('d M Y'))
        ->assertSee('Aktif')
        ->assertSee($ownAssignment->status->label())
        ->assertDontSee($otherSchedule->title)
        ->assertDontSee($unassignedSchedule->title)
        ->assertDontSee('Edit')
        ->assertDontSee('Hapus jadwal')
        ->assertDontSee('Tugaskan');

    $otherResponse = $this->withoutVite()
        ->actingAs($otherTechnician)
        ->get(route('maintenance.schedules.my-schedules.index'));

    $otherResponse->assertOk()
        ->assertSee($otherSchedule->title)
        ->assertSee($otherFacility->name)
        ->assertSee($otherAssignment->status->label())
        ->assertDontSee($ownSchedule->title);
});

it('forbids supervisors from opening the technician schedule page', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();

    $this->actingAs($supervisor)
        ->get(route('maintenance.schedules.my-schedules.index'))
        ->assertForbidden();
});

it('allows a supervisor to open schedule index create show and edit pages', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $schedule = MaintenanceSchedule::factory()->create();

    $indexResponse = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.schedules.index'));
    $createResponse = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.schedules.create'));
    $showResponse = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.schedules.show', $schedule));
    $editResponse = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.schedules.edit', $schedule));

    $indexResponse->assertOk()->assertSee('Jadwal Pemeliharaan Preventif');
    $createResponse->assertOk()->assertSee('Tambah Jadwal Pemeliharaan');
    $showResponse->assertOk()->assertSee($schedule->title);
    $editResponse->assertOk()->assertSee('Edit Jadwal Pemeliharaan');
});

it('stores a schedule with its creator and calculated interval days', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $facility = Facility::factory()->create();

    $response = $this->actingAs($supervisor)
        ->post(route('maintenance.schedules.store'), [
            'facility_id' => $facility->id,
            'title' => 'Quarterly pump inspection',
            'description' => 'Inspect the pump and its controls.',
            'interval_type' => ScheduleInterval::Quarterly->value,
            'start_date' => '2026-04-12',
            'end_date' => '2027-04-12',
            'is_active' => true,
        ]);

    $schedule = MaintenanceSchedule::query()->latest('id')->firstOrFail();

    $response->assertRedirect(route('maintenance.schedules.show', $schedule));
    $response->assertSessionHas('status', 'Jadwal pemeliharaan berhasil dibuat.');
    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $schedule->id,
        'facility_id' => $facility->id,
        'created_by' => $supervisor->id,
        'interval_type' => ScheduleInterval::Quarterly->value,
        'interval_days' => 90,
    ]);
    expect($schedule->start_date->toDateString())->toBe('2026-04-12');
    expect($schedule->next_due_date->toDateString())->toBe('2026-04-12');
});

it('rejects a schedule whose end date is before its start date', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $facility = Facility::factory()->create();

    $response = $this->from(route('maintenance.schedules.create'))
        ->actingAs($supervisor)
        ->post(route('maintenance.schedules.store'), [
            'facility_id' => $facility->id,
            'title' => 'Invalid date schedule',
            'interval_type' => ScheduleInterval::Monthly->value,
            'start_date' => '2026-04-12',
            'end_date' => '2026-04-11',
        ]);

    $response->assertRedirect(route('maintenance.schedules.create'));
    $response->assertSessionHasErrors([
        'end_date' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
    ]);
    $this->assertDatabaseCount('maintenance_schedules', 0);
});

it('rejects a schedule with an invalid interval type', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $facility = Facility::factory()->create();

    $response = $this->from(route('maintenance.schedules.create'))
        ->actingAs($supervisor)
        ->post(route('maintenance.schedules.store'), [
            'facility_id' => $facility->id,
            'title' => 'Invalid interval schedule',
            'interval_type' => 'daily',
            'start_date' => '2026-04-12',
        ]);

    $response->assertRedirect(route('maintenance.schedules.create'));
    $response->assertSessionHasErrors([
        'interval_type' => 'Interval jadwal yang dipilih tidak valid.',
    ]);
    $this->assertDatabaseCount('maintenance_schedules', 0);
});

it('updates a schedule and recalculates its first due date', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $schedule = MaintenanceSchedule::factory()->create([
        'interval_type' => ScheduleInterval::Monthly,
        'start_date' => '2026-01-10',
        'next_due_date' => '2026-01-10',
    ]);
    $facility = Facility::factory()->create();

    $response = $this->actingAs($supervisor)
        ->put(route('maintenance.schedules.update', $schedule), [
            'facility_id' => $facility->id,
            'title' => 'Updated inspection schedule',
            'description' => 'Updated description.',
            'interval_type' => ScheduleInterval::Annually->value,
            'start_date' => '2026-05-08',
            'end_date' => null,
            'is_active' => true,
        ]);

    $response->assertRedirect(route('maintenance.schedules.show', $schedule));
    $response->assertSessionHas('status', 'Jadwal pemeliharaan berhasil diperbarui.');
    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $schedule->id,
        'facility_id' => $facility->id,
        'title' => 'Updated inspection schedule',
        'interval_type' => ScheduleInterval::Annually->value,
        'interval_days' => 365,
    ]);
    expect($schedule->fresh()->start_date->toDateString())->toBe('2026-05-08');
    expect($schedule->fresh()->next_due_date->toDateString())->toBe('2026-05-08');
});

it('toggles a schedule active state', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $schedule = MaintenanceSchedule::factory()->create();

    $response = $this->from(route('maintenance.schedules.show', $schedule))
        ->actingAs($supervisor)
        ->patch(route('maintenance.schedules.toggle-active', $schedule));

    $response->assertRedirect(route('maintenance.schedules.show', $schedule));
    $response->assertSessionHas('status', 'Jadwal pemeliharaan berhasil dinonaktifkan.');
    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $schedule->id,
        'is_active' => false,
    ]);
});

it('soft deletes a schedule that has no assignment history', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $schedule = MaintenanceSchedule::factory()->create();

    $response = $this->actingAs($supervisor)
        ->delete(route('maintenance.schedules.destroy', $schedule));

    $response->assertRedirect(route('maintenance.schedules.index'));
    $response->assertSessionHas('status', 'Jadwal pemeliharaan berhasil dihapus.');
    $this->assertSoftDeleted('maintenance_schedules', ['id' => $schedule->id]);
});

it('deactivates a schedule with assignment history instead of deleting it', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $schedule = MaintenanceSchedule::factory()->create();
    Assignment::factory()->create([
        'report_id' => null,
        'maintenance_schedule_id' => $schedule->id,
        'status' => AssignmentStatus::Completed,
    ]);

    $response = $this->actingAs($supervisor)
        ->delete(route('maintenance.schedules.destroy', $schedule));

    $response->assertRedirect(route('maintenance.schedules.index'));
    $response->assertSessionHas('status', 'Jadwal memiliki riwayat penugasan sehingga dinonaktifkan.');
    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $schedule->id,
        'is_active' => false,
        'deleted_at' => null,
    ]);
});

it('filters the schedule index to overdue and upcoming schedules', function () {
    $this->travelTo('2026-06-15 12:00:00');
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    MaintenanceSchedule::factory()->create([
        'title' => 'Filter-Overdue',
        'next_due_date' => '2026-06-14',
    ]);
    MaintenanceSchedule::factory()->create([
        'title' => 'Filter-Upcoming',
        'next_due_date' => '2026-06-20',
    ]);
    MaintenanceSchedule::factory()->create([
        'title' => 'Filter-Future',
        'next_due_date' => '2026-06-25',
    ]);
    MaintenanceSchedule::factory()->inactive()->create([
        'title' => 'Filter-Inactive-Overdue',
        'next_due_date' => '2026-06-14',
    ]);

    $overdueResponse = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.schedules.index', ['due' => 'overdue']));
    $upcomingResponse = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.schedules.index', ['due' => 'upcoming']));

    $overdueResponse->assertOk()
        ->assertSee('Filter-Overdue')
        ->assertDontSee('Filter-Upcoming')
        ->assertDontSee('Filter-Inactive-Overdue');
    $upcomingResponse->assertOk()
        ->assertSee('Filter-Upcoming')
        ->assertDontSee('Filter-Overdue')
        ->assertDontSee('Filter-Future')
        ->assertDontSee('Filter-Inactive-Overdue');
});

it('assigns a schedule to an officer and rejects a second active assignment', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $schedule = MaintenanceSchedule::factory()->create();
    $officer = MaintenanceOfficer::factory()->create();
    $payload = [
        'officer_id' => $officer->id,
        'instruction_notes' => 'Periksa panel kontrol.',
    ];

    $firstResponse = $this->actingAs($supervisor)
        ->post(route('maintenance.schedules.assign', $schedule), $payload);

    $firstResponse->assertRedirect(route('maintenance.schedules.show', $schedule));
    $firstResponse->assertSessionHas('status', 'Jadwal berhasil ditugaskan kepada petugas.');
    $this->assertDatabaseHas('assignments', [
        'report_id' => null,
        'maintenance_schedule_id' => $schedule->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => AssignmentStatus::Assigned->value,
        'instruction_notes' => 'Periksa panel kontrol.',
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $officer->user_id,
        'type' => NotificationType::NewAssignment->value,
    ]);

    $secondResponse = $this->from(route('maintenance.schedules.show', $schedule))
        ->actingAs($supervisor)
        ->post(route('maintenance.schedules.assign', $schedule), $payload);

    $secondResponse->assertRedirect(route('maintenance.schedules.show', $schedule));
    $secondResponse->assertSessionHasErrors([
        'error' => 'Jadwal pemeliharaan masih memiliki penugasan aktif.',
    ]);
    $this->assertDatabaseCount('assignments', 1);
    $this->assertDatabaseCount('notifications', 1);
});
