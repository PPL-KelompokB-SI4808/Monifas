<?php

/**
 * Strategi Pengujian
 *
 * Tujuan/PBI/UAT: PBI-MNT-02; memastikan supervisor hanya menugaskan laporan terverifikasi kepada petugas yang memenuhi syarat, memenuhi SLA/notifikasi, serta dapat memfilter, mengalihkan, dan membatalkan penugasan.
 * Pendekatan: black-box end-to-end melalui browser; memeriksa respons halaman, hasil interaksi, dan state database/side effect.
 *
 * Partisi ekuivalensi:
 * - Status laporan Pending tidak dapat ditugaskan; Verified dapat diproses.
 * - Petugas aktif, tersedia, dan di bawah kapasitas masuk rekomendasi; kapasitas penuh, tidak tersedia, Busy, atau nonaktif dikecualikan.
 * - Alasan pengalihan/pembatalan kosong ditolak; alasan non-kosong diterima dan tersimpan.
 * - Filter status Completed membedakan assignment Assigned; filter nama petugas hanya menampilkan assignment petugas terpilih.
 * - Supervisor dapat mengelola penugasan; Technician hanya membaca assignment miliknya; Admin dapat membuka pemantauan global.
 *
 * Kondisi batas yang diuji: kapasitas penuh (max_active_tasks=1 dengan satu tugas aktif) tidak direkomendasikan; kapasitas hampir penuh (max_active_tasks=3 dengan dua tugas aktif) masih direkomendasikan; alasan kosong ditolak; SLA diverifikasi pada 60 menit untuk respons dan 240 menit untuk penyelesaian.
 *
 * Skenario:
 * - Happy path: laporan Verified ditugaskan ke kandidat dengan beban terendah, SLA/notifikasi tersimpan, alasan valid memungkinkan pengalihan dan pembatalan, serta filter status/petugas bekerja.
 * - Negative path: laporan Pending ditolak; kandidat penuh/tidak tersedia/Busy/nonaktif dikecualikan; alasan kosong menolak pengalihan dan pembatalan.
 * - RBAC: Technician hanya melihat assignment petugasnya sendiri; Admin dapat melihat pemantauan assignment global.
 *
 * Data uji: role Supervisor, Technician, Admin; laporan Pending, Verified, dan Assigned; kandidat tersedia dengan beban 0, 2/3, dan penuh 1/1, serta kandidat Unavailable, Busy, dan nonaktif; alasan kosong/non-kosong.
 */
use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\OfficerAvailability;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

function createSupervisorAssignmentDuskUser(UserRole $role, string $name): User
{
    $roleRecord = Role::query()->firstOrCreate(
        ['slug' => $role->value],
        ['name' => $role->label(), 'description' => $role->label().' role'],
    );

    return User::factory()->create([
        'role_id' => $roleRecord->id,
        'name' => $name,
    ]);
}

function attachAssignmentOfficerCoverage(MaintenanceOfficer $officer, Report $report): void
{
    $officer->skills()->attach($report->facility->facility_category_id);
    $officer->zones()->attach($report->location_id, ['area_zone_id' => null]);
}

test('laporan pending tidak dapat ditugaskan', function () {
    $supervisor = createSupervisorAssignmentDuskUser(UserRole::Supervisor, 'Supervisor Pending Dusk');
    $pendingReport = Report::factory()->create([
        'title' => 'Laporan belum diverifikasi',
    ]);

    $this->browse(function (Browser $browser) use ($supervisor, $pendingReport): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.assignments.create', $pendingReport))
            ->assertPathIs('/dashboard/maintenance/assignments')
            ->assertSee('Laporan ini belum diverifikasi dan tidak dapat ditugaskan.');
    });

    $this->assertDatabaseCount('assignments', 0);
    $this->assertDatabaseHas('reports', [
        'id' => $pendingReport->id,
        'status' => ReportStatus::Pending->value,
    ]);
});

test('rekomendasi mengurutkan beban terendah dan penugasan menyimpan SLA serta notifikasi teknisi', function () {
    $supervisor = createSupervisorAssignmentDuskUser(UserRole::Supervisor, 'Supervisor Assign Dusk');
    $priority = ReportPriority::factory()->emergency()->create();
    $report = Report::factory()->verified()->create([
        'priority_id' => $priority->id,
        'title' => 'Kerusakan untuk penugasan',
    ]);
    $report->building->update(['area_zone_id' => null]);

    $lowLoadUser = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Beban Rendah');
    $highLoadUser = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Beban Tinggi');
    $fullUser = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Penuh');
    $unavailableUser = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Tidak Tersedia');
    $busyUser = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Sibuk');
    $inactiveUser = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Nonaktif');

    $lowLoadOfficer = MaintenanceOfficer::factory()->for($lowLoadUser)->create();
    $highLoadOfficer = MaintenanceOfficer::factory()->for($highLoadUser)->create(['max_active_tasks' => 3]);
    $fullOfficer = MaintenanceOfficer::factory()->for($fullUser)->create(['max_active_tasks' => 1]);
    $unavailableOfficer = MaintenanceOfficer::factory()->for($unavailableUser)->create([
        'availability_status' => OfficerAvailability::Unavailable,
    ]);
    $busyOfficer = MaintenanceOfficer::factory()->busy()->for($busyUser)->create();
    $inactiveOfficer = MaintenanceOfficer::factory()->inactive()->for($inactiveUser)->create();

    foreach ([$lowLoadOfficer, $highLoadOfficer, $fullOfficer, $unavailableOfficer, $busyOfficer, $inactiveOfficer] as $officer) {
        attachAssignmentOfficerCoverage($officer, $report);
    }

    Assignment::factory()->assigned()->create(['officer_id' => $highLoadOfficer->id]);
    Assignment::factory()->create([
        'officer_id' => $highLoadOfficer->id,
        'status' => AssignmentStatus::InProgress,
    ]);
    Assignment::factory()->assigned()->create(['officer_id' => $fullOfficer->id]);

    $this->browse(function (Browser $browser) use ($supervisor, $report, $lowLoadOfficer, $highLoadOfficer, $lowLoadUser, $highLoadUser, $fullUser, $unavailableUser, $busyUser, $inactiveUser): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.assignments.index'))
            ->click('@assignment-create-report-'.$report->id)
            ->assertPathIs('/dashboard/maintenance/reports/'.$report->id.'/assignments/create');

        $recommendedOfficerIds = $browser->script("return Array.from(document.querySelectorAll('[dusk^=\"assignment-recommendation-\"]')).map((recommendation) => Number(recommendation.querySelector('input[name=\"officer_id\"]').value));")[0];
        $this->assertSame([$lowLoadOfficer->id, $highLoadOfficer->id], $recommendedOfficerIds);

        $browser->assertSeeIn('@assignment-recommendation-'.$lowLoadOfficer->id, $lowLoadUser->name)
            ->assertSeeIn('@assignment-recommendation-'.$highLoadOfficer->id, $highLoadUser->name)
            ->assertDontSee($fullUser->name)
            ->assertDontSee($unavailableUser->name)
            ->assertDontSee($busyUser->name)
            ->assertDontSee($inactiveUser->name)
            ->click('@assignment-officer-'.$lowLoadOfficer->id)
            ->clickAndWaitForReload('@assignment-submit')
            ->assertPathIs('/dashboard/maintenance/assignments')
            ->assertSee('Laporan berhasil ditugaskan kepada petugas.');
    });

    $assignment = Assignment::query()->where('report_id', $report->id)->firstOrFail();

    $this->assertDatabaseHas('assignments', [
        'id' => $assignment->id,
        'report_id' => $report->id,
        'officer_id' => $lowLoadOfficer->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $report->id,
        'status' => ReportStatus::Assigned->value,
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $lowLoadUser->id,
        'type' => NotificationType::NewAssignment->value,
        'title' => 'Penugasan Baru',
    ]);
    $this->assertEqualsWithDelta(60, abs($assignment->sla_response_due_at->diffInMinutes($assignment->created_at)), 1);
    $this->assertEqualsWithDelta(240, abs($assignment->sla_resolution_due_at->diffInMinutes($assignment->created_at)), 1);

    $this->browse(function (Browser $browser) use ($supervisor, $assignment): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.assignments.index'))
            ->click('@assignment-detail-'.$assignment->id)
            ->assertSee('Tenggat respons SLA')
            ->assertSee('Tenggat penyelesaian SLA');
    });
});

test('alasan wajib saat pengalihan dan pembatalan serta riwayat perubahan tersimpan', function () {
    $supervisor = createSupervisorAssignmentDuskUser(UserRole::Supervisor, 'Supervisor Reassign Dusk');
    $oldTechnician = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Lama');
    $newTechnician = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Baru');
    $report = Report::factory()->assigned()->create([
        'title' => 'Laporan untuk dialihkan',
    ]);
    $report->building->update(['area_zone_id' => null]);

    $oldOfficer = MaintenanceOfficer::factory()->for($oldTechnician)->create();
    $newOfficer = MaintenanceOfficer::factory()->for($newTechnician)->create();
    attachAssignmentOfficerCoverage($oldOfficer, $report);
    attachAssignmentOfficerCoverage($newOfficer, $report);

    $assignment = Assignment::factory()->assigned()->create([
        'report_id' => $report->id,
        'officer_id' => $oldOfficer->id,
        'assigned_by' => $supervisor->id,
    ]);

    $this->browse(function (Browser $browser) use ($supervisor, $assignment): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.assignments.show', $assignment))
            ->click('@assignment-reassign-open');

        $browser->script("document.querySelector('[dusk=\"assignment-reassign-form\"]').noValidate = true;");
        $browser->clickAndWaitForReload('@assignment-reassign-submit')
            ->assertSee('Alasan pengalihan penugasan wajib diisi.');
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $assignment->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);
    $this->assertDatabaseCount('assignments', 1);

    $this->browse(function (Browser $browser) use ($assignment, $newOfficer): void {
        $browser->visit(route('maintenance.assignments.show', $assignment))
            ->click('@assignment-reassign-open')
            ->select('@assignment-reassign-officer', (string) $newOfficer->id)
            ->type('@assignment-reassign-reason', 'Perlu penanganan oleh petugas lain.')
            ->clickAndWaitForReload('@assignment-reassign-submit')
            ->assertPathIs('/dashboard/maintenance/assignments')
            ->assertSee('Penugasan berhasil dialihkan kepada petugas baru.');
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $assignment->id,
        'status' => AssignmentStatus::Reassigned->value,
        'rejection_or_cancel_reason' => 'Perlu penanganan oleh petugas lain.',
    ]);
    $newAssignment = Assignment::query()
        ->where('report_id', $report->id)
        ->where('id', '!=', $assignment->id)
        ->firstOrFail();
    $this->assertDatabaseHas('assignments', [
        'id' => $newAssignment->id,
        'officer_id' => $newOfficer->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);

    $this->browse(function (Browser $browser) use ($newAssignment): void {
        $browser->visit(route('maintenance.assignments.show', $newAssignment))
            ->click('@assignment-cancel-open');

        $browser->script("document.querySelector('[dusk=\"assignment-cancel-form\"]').noValidate = true;");
        $browser->clickAndWaitForReload('@assignment-cancel-submit')
            ->assertSee('Alasan pembatalan penugasan wajib diisi.');
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $newAssignment->id,
        'status' => AssignmentStatus::Assigned->value,
    ]);

    $this->browse(function (Browser $browser) use ($newAssignment): void {
        $browser->visit(route('maintenance.assignments.show', $newAssignment))
            ->click('@assignment-cancel-open')
            ->type('@assignment-cancel-reason', 'Pekerjaan dibatalkan sesuai keputusan supervisor.')
            ->clickAndWaitForReload('@assignment-cancel-submit')
            ->assertPathIs('/dashboard/maintenance/assignments')
            ->assertSee('Penugasan berhasil dibatalkan.');
    });

    $this->assertDatabaseHas('assignments', [
        'id' => $newAssignment->id,
        'status' => AssignmentStatus::Cancelled->value,
        'rejection_or_cancel_reason' => 'Pekerjaan dibatalkan sesuai keputusan supervisor.',
    ]);
    $this->assertDatabaseHas('reports', [
        'id' => $report->id,
        'status' => ReportStatus::Verified->value,
    ]);
    $this->assertDatabaseCount('assignments', 2);
});

test('daftar penugasan dapat difilter berdasarkan status dan nama petugas', function () {
    $supervisor = createSupervisorAssignmentDuskUser(UserRole::Supervisor, 'Supervisor Filter Dusk');
    $firstUser = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Filter Satu');
    $secondUser = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Filter Dua');
    $firstOfficer = MaintenanceOfficer::factory()->for($firstUser)->create();
    $secondOfficer = MaintenanceOfficer::factory()->for($secondUser)->create();

    $assigned = Assignment::factory()->assigned()->create([
        'officer_id' => $firstOfficer->id,
    ]);
    $completed = Assignment::factory()->completed()->create([
        'officer_id' => $firstOfficer->id,
    ]);
    $otherOfficerAssignment = Assignment::factory()->assigned()->create([
        'officer_id' => $secondOfficer->id,
    ]);

    $this->browse(function (Browser $browser) use ($supervisor, $assigned, $completed, $otherOfficerAssignment, $secondOfficer): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.assignments.index'))
            ->select('@assignment-filter-status', AssignmentStatus::Completed->value)
            ->clickAndWaitForReload('@assignment-filter-submit')
            ->assertSee($completed->report->ticket_number)
            ->assertDontSee($assigned->report->ticket_number)
            ->visit(route('maintenance.assignments.index'))
            ->select('@assignment-filter-officer', (string) $secondOfficer->id)
            ->clickAndWaitForReload('@assignment-filter-submit')
            ->assertSee($otherOfficerAssignment->report->ticket_number)
            ->assertDontSee($assigned->report->ticket_number)
            ->assertDontSee($completed->report->ticket_number);
    });
});

test('teknisi hanya melihat penugasan miliknya dan admin dapat membuka pemantauan penugasan', function () {
    $technician = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi RBAC Dusk');
    $admin = createSupervisorAssignmentDuskUser(UserRole::Admin, 'Admin RBAC Dusk');
    $otherTechnician = createSupervisorAssignmentDuskUser(UserRole::Technician, 'Teknisi Lain RBAC Dusk');
    $technicianOfficer = MaintenanceOfficer::factory()->for($technician)->create();
    $otherOfficer = MaintenanceOfficer::factory()->for($otherTechnician)->create();
    $technicianAssignment = Assignment::factory()->assigned()->create([
        'officer_id' => $technicianOfficer->id,
    ]);
    $otherAssignment = Assignment::factory()->assigned()->create([
        'officer_id' => $otherOfficer->id,
    ]);

    $this->browse(function (Browser $browser) use ($technician, $admin, $technicianAssignment, $otherAssignment): void {
        $browser->loginAs($technician)
            ->visit(route('maintenance.assignments.index'))
            ->assertSee($technicianAssignment->report->ticket_number)
            ->assertDontSee($otherAssignment->report->ticket_number)
            ->loginAs($admin)
            ->visit(route('maintenance.assignments.index'))
            ->assertSee('Penugasan Pemeliharaan')
            ->assertSee($technicianAssignment->report->ticket_number)
            ->assertSee($otherAssignment->report->ticket_number);
    });
});
