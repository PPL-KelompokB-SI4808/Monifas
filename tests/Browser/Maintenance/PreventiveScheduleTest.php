<?php

/**
 * Strategi Pengujian
 *
 * Tujuan/PBI/UAT: PBI-MNT-04, UAT-MNT-04-03 (penugasan dan notifikasi),
 * UAT-MNT-04-04 (penyelesaian teknisi dan perhitungan siklus), UAT-MNT-04-05
 * (siklus terakhir), dan UAT-MNT-04-07 (jadwal milik teknisi).
 * Pendekatan: black-box end-to-end lewat browser, dilengkapi verifikasi database.
 *
 * Partisi ekuivalensi:
 * - Jadwal yang ditugaskan kepada teknisi login terlihat; jadwal teknisi lain tidak terlihat.
 * - Penugasan preventif tanpa report_id dapat diterima, dimulai, dan diselesaikan tanpa data Repair.
 *
 * Nilai batas:
 * - Siklus mingguan aktif maju tujuh hari setelah selesai.
 * - Jika end_date sama dengan tanggal siklus terakhir, penyelesaian menonaktifkan jadwal dan
 *   mempertahankan next_due_date pada tanggal tersebut.
 * - Transisi yang diuji: Assigned -> Accepted -> InProgress -> Completed.
 *
 * Skenario:
 * - Happy path: supervisor menugaskan jadwal melalui UI; teknisi melihat jadwal miliknya,
 *   menerima dan memulai penugasan, menyelesaikannya tanpa Repair, lalu jadwal maju satu siklus.
 * - Siklus terakhir: teknisi menyelesaikan penugasan terakhir dan jadwal menjadi nonaktif.
 *
 * Data uji: Supervisor, dua Teknisi, petugas aktif, fasilitas, jadwal mingguan jatuh tempo hari
 * ini, penugasan preventif tanpa laporan, dan end_date kosong atau sama dengan tanggal jatuh tempo.
 */
use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\ScheduleInterval;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\MaintenanceOfficer;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

/**
 * @return array{
 *     supervisor: User,
 *     technician: User,
 *     officer: MaintenanceOfficer,
 *     facility: Facility,
 *     schedule: MaintenanceSchedule
 * }
 */
function createPreventiveScheduleDuskScenario(bool $finalCycle = false): array
{
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $officer = MaintenanceOfficer::factory()->for($technician)->create();
    $facility = Facility::factory()->create();
    $dueDate = today();
    $schedule = MaintenanceSchedule::factory()->create([
        'facility_id' => $facility->id,
        'created_by' => $supervisor->id,
        'title' => 'Dusk weekly preventive inspection',
        'interval_type' => ScheduleInterval::Weekly,
        'interval_days' => ScheduleInterval::Weekly->days(),
        'start_date' => $dueDate,
        'end_date' => $finalCycle ? $dueDate : null,
        'next_due_date' => $dueDate,
        'last_completed_at' => null,
        'is_active' => true,
    ]);

    return compact('supervisor', 'technician', 'officer', 'facility', 'schedule');
}

test('UAT-MNT-04-03 04-04 04-07 supervisor assigns preventive work for the technician to complete', function () {
    $scenario = createPreventiveScheduleDuskScenario();
    $otherTechnician = User::factory()->withRole(UserRole::Technician)->create();
    $otherOfficer = MaintenanceOfficer::factory()->for($otherTechnician)->create();
    $otherSchedule = MaintenanceSchedule::factory()->create([
        'title' => 'Schedule belonging to another technician',
    ]);
    $nextDueDate = $scenario['schedule']->next_due_date->copy()->addDays(7);

    $this->browse(function (Browser $browser) use ($scenario, $otherSchedule, $otherOfficer, $nextDueDate): void {
        $browser->loginAs($scenario['supervisor'])
            ->visit(route('maintenance.schedules.show', $scenario['schedule']))
            ->select('#officer_id', (string) $scenario['officer']->id)
            ->press('Tugaskan')
            ->waitForText('Jadwal berhasil ditugaskan kepada petugas.')
            ->assertSee('Jadwal berhasil ditugaskan kepada petugas.');

        $assignment = Assignment::query()
            ->where('maintenance_schedule_id', $scenario['schedule']->id)
            ->firstOrFail();
        Assignment::factory()->create([
            'report_id' => null,
            'maintenance_schedule_id' => $otherSchedule->id,
            'officer_id' => $otherOfficer->id,
        ]);

        $browser->loginAs($scenario['technician'])
            ->visit(route('maintenance.schedules.my-schedules.index'))
            ->assertSee($scenario['schedule']->title)
            ->assertSee($scenario['facility']->name)
            ->assertSee(ScheduleInterval::Weekly->label())
            ->assertSee(AssignmentStatus::Assigned->label())
            ->assertDontSee($otherSchedule->title)
            ->visit(route('maintenance.assignments.my-tasks.index'))
            ->assertSee($scenario['schedule']->title)
            ->assertSee($scenario['facility']->name)
            ->click('@technician-task-detail-'.$assignment->id)
            ->assertSee('Preventif')
            ->assertSee(AssignmentStatus::Assigned->label())
            ->clickAndWaitForReload('@technician-task-accept')
            ->assertSee(AssignmentStatus::Accepted->label())
            ->clickAndWaitForReload('@technician-task-start')
            ->assertSee(AssignmentStatus::InProgress->label())
            ->assertMissing('@technician-task-repair-required')
            ->clickAndWaitForReload('@technician-task-complete')
            ->assertSee(AssignmentStatus::Completed->label())
            ->visit(route('maintenance.schedules.my-schedules.index'))
            ->assertSee($nextDueDate->format('d M Y'));
    });

    $assignment = Assignment::query()
        ->where('maintenance_schedule_id', $scenario['schedule']->id)
        ->firstOrFail();
    $completedSchedule = $scenario['schedule']->fresh();

    $this->assertDatabaseHas('assignments', [
        'id' => $assignment->id,
        'report_id' => null,
        'maintenance_schedule_id' => $scenario['schedule']->id,
        'officer_id' => $scenario['officer']->id,
        'assigned_by' => $scenario['supervisor']->id,
        'status' => AssignmentStatus::Completed->value,
    ]);
    expect($assignment->accepted_at)->not->toBeNull();
    expect($assignment->started_at)->not->toBeNull();
    expect($assignment->completed_at)->not->toBeNull();
    $this->assertDatabaseHas('notifications', [
        'user_id' => $scenario['technician']->id,
        'type' => NotificationType::NewAssignment->value,
        'title' => 'Penugasan Pemeliharaan Preventif',
    ]);
    $this->assertDatabaseMissing('repairs', [
        'assignment_id' => $assignment->id,
    ]);
    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $scenario['schedule']->id,
        'is_active' => true,
    ]);
    expect($completedSchedule->next_due_date->toDateString())
        ->toBe($nextDueDate->toDateString());
    expect($completedSchedule->last_completed_at)->not->toBeNull();
});

test('UAT-MNT-04-05 completing the final preventive cycle deactivates its schedule', function () {
    $scenario = createPreventiveScheduleDuskScenario(finalCycle: true);
    $lastDueDate = $scenario['schedule']->next_due_date->toDateString();

    $this->browse(function (Browser $browser) use ($scenario): void {
        $browser->loginAs($scenario['supervisor'])
            ->visit(route('maintenance.schedules.show', $scenario['schedule']))
            ->select('#officer_id', (string) $scenario['officer']->id)
            ->press('Tugaskan')
            ->waitForText('Jadwal berhasil ditugaskan kepada petugas.')
            ->assertSee('Jadwal berhasil ditugaskan kepada petugas.');

        $assignment = Assignment::query()
            ->where('maintenance_schedule_id', $scenario['schedule']->id)
            ->firstOrFail();

        $browser->loginAs($scenario['technician'])
            ->visit(route('maintenance.assignments.my-tasks.show', $assignment))
            ->clickAndWaitForReload('@technician-task-accept')
            ->clickAndWaitForReload('@technician-task-start')
            ->assertMissing('@technician-task-repair-required')
            ->clickAndWaitForReload('@technician-task-complete')
            ->assertSee(AssignmentStatus::Completed->label())
            ->visit(route('maintenance.schedules.my-schedules.index'))
            ->assertSee($scenario['schedule']->title)
            ->assertSee('Nonaktif')
            ->assertSee($scenario['schedule']->next_due_date->format('d M Y'));
    });

    $assignment = Assignment::query()
        ->where('maintenance_schedule_id', $scenario['schedule']->id)
        ->firstOrFail();
    $completedSchedule = $scenario['schedule']->fresh();

    $this->assertDatabaseHas('assignments', [
        'id' => $assignment->id,
        'report_id' => null,
        'status' => AssignmentStatus::Completed->value,
    ]);
    expect($assignment->accepted_at)->not->toBeNull();
    expect($assignment->started_at)->not->toBeNull();
    expect($assignment->completed_at)->not->toBeNull();
    $this->assertDatabaseMissing('repairs', [
        'assignment_id' => $assignment->id,
    ]);
    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $scenario['schedule']->id,
        'is_active' => false,
    ]);
    expect($completedSchedule->next_due_date->toDateString())->toBe($lastDueDate);
    expect($completedSchedule->last_completed_at)->not->toBeNull();
});
