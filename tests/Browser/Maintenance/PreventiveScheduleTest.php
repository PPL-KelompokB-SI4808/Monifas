<?php

/**
 * Strategi Pengujian
 *
 * Tujuan/PBI/UAT: PBI-MNT-04, mencakup UAT-MNT-04-01 sampai UAT-MNT-04-07:
 * pembuatan jadwal, filter jatuh tempo, penugasan, penyelesaian siklus, batas siklus terakhir,
 * pengubahan/penghapusan jadwal, dan daftar jadwal teknisi.
 * Pendekatan: black-box end-to-end lewat browser, dengan verifikasi UI dan database.
 *
 * Partisi ekuivalensi:
 * - Jadwal aktif jatuh tempo hari ini dan kemarin masuk filter yang berbeda; jadwal nonaktif
 *   tidak masuk filter upcoming maupun overdue.
 * - Jadwal tanpa riwayat penugasan di-soft-delete; jadwal dengan riwayat hanya dinonaktifkan.
 * - Jadwal yang ditugaskan kepada teknisi login terlihat; jadwal teknisi lain tidak terlihat.
 * - Penugasan preventif tanpa report_id dapat diterima, dimulai, dan diselesaikan tanpa data Repair.
 *
 * Nilai batas:
 * - Hari ini termasuk upcoming; satu hari sebelumnya termasuk overdue.
 * - Siklus mingguan terakhir yang jatuh pada end_date menonaktifkan jadwal setelah selesai.
 * - Transisi yang diuji: Assigned -> Accepted -> InProgress -> Completed.
 *
 * Skenario:
 * - Happy path UAT-MNT-04-01: Supervisor membuat jadwal melalui form dan interval hari serta
 *   next_due_date tersimpan sesuai ScheduleService.
 * - Happy path UAT-MNT-04-02: filter upcoming/overdue membedakan jatuh tempo hari ini/kemarin
 *   dan mengecualikan jadwal nonaktif.
 * - Happy path UAT-MNT-04-03, 04-04, dan 04-07: Supervisor menugaskan jadwal, teknisi melihat
 *   hanya jadwalnya, menerima/memulai/menyelesaikan tugas, dan jadwal maju satu interval.
 * - Happy path UAT-MNT-04-05: penyelesaian pada siklus terakhir menonaktifkan jadwal.
 * - Happy path UAT-MNT-04-06: Supervisor mengubah interval, menghapus jadwal tanpa riwayat,
 *   dan menghapus jadwal ber-riwayat yang harus dipertahankan dalam keadaan nonaktif.
 * - Negative path UAT-MNT-04-01: form menolak end_date sebelum start_date.
 * - RBAC UAT-MNT-04-03: teknisi mendapat 403 saat membuka halaman manajemen jadwal.
 *
 * Data uji: Supervisor, dua Teknisi, petugas aktif, fasilitas, jadwal aktif/nonaktif dengan
 * next_due_date hari ini/kemarin yang ditetapkan eksplisit, penugasan preventif tanpa laporan,
 * interval mingguan, dan end_date kosong/sebatas tanggal siklus terakhir.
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

function setPreventiveScheduleFormDates(Browser $browser, string $startDate, string $endDate): void
{
    $browser->script([
        "document.querySelector('#start_date').value = '{$startDate}';",
        "document.querySelector('#start_date').dispatchEvent(new Event('input', { bubbles: true }));",
        "document.querySelector('#start_date').dispatchEvent(new Event('change', { bubbles: true }));",
        "document.querySelector('#end_date').value = '{$endDate}';",
        "document.querySelector('#end_date').dispatchEvent(new Event('input', { bubbles: true }));",
        "document.querySelector('#end_date').dispatchEvent(new Event('change', { bubbles: true }));",
    ]);
}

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

test('UAT-MNT-04-01 supervisor creates a preventive schedule through the form', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $facility = Facility::factory()->create();
    $title = 'Semiannual dusk schedule creation';
    $startDate = today()->addDays(3);
    $endDate = $startDate->copy()->addMonthsNoOverflow(6);

    $this->browse(function (Browser $browser) use ($supervisor, $facility, $title, $startDate, $endDate): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.schedules.create'))
            ->select('#facility_id', (string) $facility->id)
            ->type('#title', $title)
            ->select('#interval_type', ScheduleInterval::SemiAnnually->value);

        setPreventiveScheduleFormDates($browser, $startDate->toDateString(), $endDate->toDateString());

        $browser->press('Simpan Jadwal')
            ->waitForText('Jadwal pemeliharaan berhasil dibuat.')
            ->assertSee($title)
            ->assertSee($facility->name)
            ->assertSee('Semesteran (180 hari)')
            ->assertSee($startDate->format('d M Y'))
            ->assertSee($endDate->format('d M Y'));
    });

    $schedule = MaintenanceSchedule::query()
        ->where('title', $title)
        ->firstOrFail();

    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $schedule->id,
        'facility_id' => $facility->id,
        'created_by' => $supervisor->id,
        'interval_type' => ScheduleInterval::SemiAnnually->value,
        'interval_days' => ScheduleInterval::SemiAnnually->days(),
        'start_date' => $startDate->toDateString(),
        'end_date' => $endDate->toDateString(),
        'next_due_date' => $startDate->toDateString(),
    ]);
});

test('UAT-MNT-04-02 supervisor filters today as upcoming and yesterday as overdue', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $facility = Facility::factory()->create();
    $schedules = [
        'upcoming' => MaintenanceSchedule::factory()->create([
            'facility_id' => $facility->id,
            'created_by' => $supervisor->id,
            'title' => 'Today upcoming schedule',
            'next_due_date' => today(),
            'is_active' => true,
        ]),
        'overdue' => MaintenanceSchedule::factory()->create([
            'facility_id' => $facility->id,
            'created_by' => $supervisor->id,
            'title' => 'Yesterday overdue schedule',
            'next_due_date' => today()->subDay(),
            'is_active' => true,
        ]),
        'inactiveUpcoming' => MaintenanceSchedule::factory()->inactive()->create([
            'facility_id' => $facility->id,
            'created_by' => $supervisor->id,
            'title' => 'Inactive today schedule',
            'next_due_date' => today(),
        ]),
        'inactiveOverdue' => MaintenanceSchedule::factory()->inactive()->create([
            'facility_id' => $facility->id,
            'created_by' => $supervisor->id,
            'title' => 'Inactive yesterday schedule',
            'next_due_date' => today()->subDay(),
        ]),
    ];

    $this->browse(function (Browser $browser) use ($supervisor, $schedules): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.schedules.index'))
            ->select('#due', 'upcoming')
            ->clickAndWaitForReload('@schedule-filter-submit')
            ->assertQueryStringHas('due', 'upcoming')
            ->assertSee($schedules['upcoming']->title)
            ->assertDontSee($schedules['overdue']->title)
            ->assertDontSee($schedules['inactiveUpcoming']->title)
            ->assertDontSee($schedules['inactiveOverdue']->title)
            ->select('#due', 'overdue')
            ->clickAndWaitForReload('@schedule-filter-submit')
            ->assertQueryStringHas('due', 'overdue')
            ->assertSee($schedules['overdue']->title)
            ->assertDontSee($schedules['upcoming']->title)
            ->assertDontSee($schedules['inactiveUpcoming']->title)
            ->assertDontSee($schedules['inactiveOverdue']->title);
    });
});

test('UAT-MNT-04-03 UAT-MNT-04-04 UAT-MNT-04-07 supervisor assigns preventive work for the technician to complete', function () {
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

test('UAT-MNT-04-06 supervisor edits and deletes preventive schedules according to history', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $officer = MaintenanceOfficer::factory()->for($technician)->create();
    $facility = Facility::factory()->create();
    $scheduleWithoutHistory = MaintenanceSchedule::factory()->create([
        'facility_id' => $facility->id,
        'created_by' => $supervisor->id,
        'title' => 'Dusk schedule without history',
    ]);
    $scheduleWithHistory = MaintenanceSchedule::factory()->create([
        'facility_id' => $facility->id,
        'created_by' => $supervisor->id,
        'title' => 'Dusk schedule with history',
    ]);
    $assignment = Assignment::factory()->create([
        'report_id' => null,
        'maintenance_schedule_id' => $scheduleWithHistory->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => AssignmentStatus::Completed,
    ]);

    $this->browse(function (Browser $browser) use ($supervisor, $scheduleWithoutHistory, $scheduleWithHistory): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.schedules.edit', $scheduleWithoutHistory))
            ->select('#interval_type', ScheduleInterval::Quarterly->value)
            ->press('Simpan Perubahan')
            ->waitForText('Jadwal pemeliharaan berhasil diperbarui.')
            ->assertSee('Triwulanan (90 hari)')
            ->visit(route('maintenance.schedules.index'))
            ->click('@schedule-delete-'.$scheduleWithoutHistory->id)
            ->acceptDialog()
            ->waitForLocation(route('maintenance.schedules.index'))
            ->assertSee('Jadwal pemeliharaan berhasil dihapus.')
            ->assertMissing('@schedule-row-'.$scheduleWithoutHistory->id)
            ->click('@schedule-delete-'.$scheduleWithHistory->id)
            ->acceptDialog()
            ->waitForLocation(route('maintenance.schedules.index'))
            ->assertSee('Jadwal memiliki riwayat penugasan sehingga dinonaktifkan.')
            ->assertSeeIn('@schedule-row-'.$scheduleWithHistory->id, 'Nonaktif');
    });

    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $scheduleWithoutHistory->id,
        'interval_type' => ScheduleInterval::Quarterly->value,
        'interval_days' => ScheduleInterval::Quarterly->days(),
    ]);
    $this->assertSoftDeleted('maintenance_schedules', [
        'id' => $scheduleWithoutHistory->id,
    ]);
    $this->assertDatabaseHas('maintenance_schedules', [
        'id' => $scheduleWithHistory->id,
        'is_active' => false,
        'deleted_at' => null,
    ]);
    $this->assertDatabaseHas('assignments', [
        'id' => $assignment->id,
        'maintenance_schedule_id' => $scheduleWithHistory->id,
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
        'status' => AssignmentStatus::Completed->value,
    ]);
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

test('UAT-MNT-04-01 negative path rejects an end date before the start date', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
    $facility = Facility::factory()->create();
    $title = 'Invalid dusk date range';
    $startDate = today()->addDays(2);
    $endDate = today()->addDay();

    $this->browse(function (Browser $browser) use ($supervisor, $facility, $title, $startDate, $endDate): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.schedules.create'))
            ->select('#facility_id', (string) $facility->id)
            ->type('#title', $title)
            ->select('#interval_type', ScheduleInterval::Monthly->value);

        setPreventiveScheduleFormDates($browser, $startDate->toDateString(), $endDate->toDateString());

        $browser->press('Simpan Jadwal')
            ->waitForText('Tanggal selesai harus sama dengan atau setelah tanggal mulai.')
            ->assertSee('Tanggal selesai harus sama dengan atau setelah tanggal mulai.');
    });

    $this->assertDatabaseMissing('maintenance_schedules', [
        'title' => $title,
    ]);
});

test('UAT-MNT-04-03 RBAC denies technician access to schedule management', function () {
    $technician = User::factory()->withRole(UserRole::Technician)->create();

    $this->browse(function (Browser $browser) use ($technician): void {
        $browser->loginAs($technician)
            ->visit(route('maintenance.schedules.index'))
            ->assertSee('403');
    });
});
