<?php

/**
 * Strategi Pengujian
 *
 * Tujuan/PBI/UAT: PBI-MNT-01; memastikan supervisor mengelola petugas, menyinkronkan keahlian/wilayah, melihat riwayat, memfilter direktori, dan menghapus petugas tanpa menghilangkan assignment lama.
 * Pendekatan: black-box end-to-end melalui browser; verifikasi tampilan, navigasi, dan perubahan data yang terlihat/persisten.
 *
 * Partisi ekuivalensi:
 * - employee_code unik diterima (happy path); kode yang sudah dipakai ditolak (form menampilkan error).
 * - max_active_tasks positif diterima; nilai kosong ditolak pada OfficerCrudTest::store menolak data officer yang tidak valid.
 * - skill_ids dan zone_ids dari data aktif diterima dan dapat diganti; payload keahlian/wilayah malformed atau tidak dikenal ditolak pada OfficerCrudTest::store menolak daftar keahlian dan wilayah yang tidak valid.
 * - status ketersediaan Available dan Busy ditampilkan; Available dapat di-toggle, Busy tidak menyediakan aksi toggle. Status filter tidak dikenal ditolak pada OfficerCrudTest::filter menolak status ketersediaan yang tidak dikenal.
 * - Supervisor/Admin dapat mengakses direktori; Technician ditolak.
 *
 * Kondisi batas yang diuji: transisi Available -> Unavailable -> Available; petugas Busy tidak dapat di-toggle; soft delete menghapus rekomendasi baru tetapi mempertahankan assignment historis yang selesai.
 *
 * Skenario:
 * - Happy path: supervisor membuat/memperbarui keahlian dan wilayah; membuka detail serta riwayat aktif/selesai; memfilter berdasarkan keahlian, wilayah, dan ketersediaan.
 * - Negative path: employee_code duplikat ditolak; petugas Busy tidak dapat di-toggle; petugas terhapus tidak direkomendasikan lagi.
 * - RBAC: Technician menerima akses ditolak dan Admin dapat membuka direktori.
 *
 * Data uji: role Supervisor, Technician, Admin; kode petugas unik dan duplikat; kategori fasilitas/lokasi aktif; status Available dan Busy; assignment selesai dan aktif.
 */
use App\Enums\AssignmentStatus;
use App\Enums\OfficerAvailability;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

function createMaintenanceOfficerDuskUser(UserRole $role, string $name): User
{
    $roleRecord = Role::factory()->create([
        'name' => $role->label(),
        'slug' => $role->value,
    ]);

    return User::factory()->create([
        'role_id' => $roleRecord->id,
        'name' => $name,
    ]);
}

test('supervisor membuat dan memperbarui petugas beserta keahlian dan wilayah kerja', function () {
    $supervisor = createMaintenanceOfficerDuskUser(UserRole::Supervisor, 'Supervisor Dusk');
    $technician = createMaintenanceOfficerDuskUser(UserRole::Technician, 'Teknisi Dusk');
    $initialSkill = FacilityCategory::factory()->create();
    $updatedSkill = FacilityCategory::factory()->create();
    $initialLocation = Location::factory()->create();
    $updatedLocation = Location::factory()->create();

    $this->browse(function (Browser $browser) use (
        $supervisor,
        $technician,
        $initialSkill,
        $updatedSkill,
        $initialLocation,
        $updatedLocation,
    ): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.officers.create'))
            ->select('#user_id', (string) $technician->id)
            ->type('#employee_code', 'MNT-DUSK-CREATE-01')
            ->type('#max_active_tasks', '4')
            ->select('@officer-skill-ids', [(string) $initialSkill->id])
            ->select('@officer-zone-ids', [(string) $initialLocation->id])
            ->waitForReload(function (Browser $browser): void {
                $browser->press('Simpan Petugas');
            })
            ->assertPathIs('/dashboard/maintenance/officers');

        $officer = MaintenanceOfficer::query()
            ->where('employee_code', 'MNT-DUSK-CREATE-01')
            ->firstOrFail();

        $this->assertDatabaseHas('maintenance_officer_skills', [
            'maintenance_officer_id' => $officer->id,
            'facility_category_id' => $initialSkill->id,
        ]);
        $this->assertDatabaseHas('maintenance_officer_zones', [
            'maintenance_officer_id' => $officer->id,
            'location_id' => $initialLocation->id,
            'area_zone_id' => null,
        ]);

        $browser->visit(route('maintenance.officers.edit', $officer))
            ->select('@officer-skill-ids', [(string) $updatedSkill->id])
            ->select('@officer-zone-ids', [(string) $updatedLocation->id])
            ->waitForReload(function (Browser $browser): void {
                $browser->press('Simpan Perubahan');
            })
            ->assertPathIs('/dashboard/maintenance/officers');

        $this->assertDatabaseHas('maintenance_officer_skills', [
            'maintenance_officer_id' => $officer->id,
            'facility_category_id' => $updatedSkill->id,
        ]);
        $this->assertDatabaseMissing('maintenance_officer_skills', [
            'maintenance_officer_id' => $officer->id,
            'facility_category_id' => $initialSkill->id,
        ]);
        $this->assertDatabaseHas('maintenance_officer_zones', [
            'maintenance_officer_id' => $officer->id,
            'location_id' => $updatedLocation->id,
            'area_zone_id' => null,
        ]);
        $this->assertDatabaseMissing('maintenance_officer_zones', [
            'maintenance_officer_id' => $officer->id,
            'location_id' => $initialLocation->id,
        ]);
    });
});

test('toggle ketersediaan memperbarui badge dan tidak tersedia untuk petugas busy', function () {
    $supervisor = createMaintenanceOfficerDuskUser(UserRole::Supervisor, 'Supervisor Toggle Dusk');
    $availableOfficer = MaintenanceOfficer::factory()->create([
        'employee_code' => 'MNT-DUSK-TOGGLE-01',
        'availability_status' => OfficerAvailability::Available,
    ]);
    $busyOfficer = MaintenanceOfficer::factory()->busy()->create([
        'employee_code' => 'MNT-DUSK-TOGGLE-BUSY',
    ]);

    $this->browse(function (Browser $browser) use ($supervisor, $availableOfficer, $busyOfficer): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.officers.index'))
            ->assertSeeIn('@officer-availability-'.$availableOfficer->id, 'Tersedia')
            ->clickAndWaitForReload('@officer-toggle-availability-'.$availableOfficer->id)
            ->assertSeeIn('@officer-availability-'.$availableOfficer->id, 'Tidak tersedia');

        $this->assertDatabaseHas('maintenance_officers', [
            'id' => $availableOfficer->id,
            'availability_status' => OfficerAvailability::Unavailable->value,
        ]);

        $browser->clickAndWaitForReload('@officer-toggle-availability-'.$availableOfficer->id)
            ->assertSeeIn('@officer-availability-'.$availableOfficer->id, 'Tersedia')
            ->assertSeeIn('@officer-availability-'.$busyOfficer->id, 'Sibuk')
            ->assertMissing('@officer-toggle-availability-'.$busyOfficer->id);

        $this->assertDatabaseHas('maintenance_officers', [
            'id' => $availableOfficer->id,
            'availability_status' => OfficerAvailability::Available->value,
        ]);
        $this->assertDatabaseHas('maintenance_officers', [
            'id' => $busyOfficer->id,
            'availability_status' => OfficerAvailability::Busy->value,
        ]);
    });
});

test('detail petugas menampilkan profil dan riwayat assignment termasuk yang selesai', function () {
    $supervisor = createMaintenanceOfficerDuskUser(UserRole::Supervisor, 'Supervisor History Dusk');
    $officer = MaintenanceOfficer::factory()->create([
        'employee_code' => 'MNT-DUSK-HISTORY-01',
    ]);
    $skill = FacilityCategory::factory()->create();
    $location = Location::factory()->create();
    $officer->skills()->attach($skill);
    $officer->zones()->attach($location->id, ['area_zone_id' => null]);
    $completedAssignment = Assignment::factory()->completed()->create([
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
    ]);
    $activeAssignment = Assignment::factory()->assigned()->create([
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
    ]);

    $this->browse(function (Browser $browser) use (
        $supervisor,
        $officer,
        $skill,
        $location,
        $completedAssignment,
        $activeAssignment,
    ): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.officers.index'))
            ->click('@officer-detail-'.$officer->id)
            ->assertPathIs('/dashboard/maintenance/officers/'.$officer->id)
            ->assertSee($officer->user->name)
            ->assertSee($officer->employee_code)
            ->assertSee($skill->name)
            ->assertSee($location->name)
            ->assertSee($completedAssignment->report->ticket_number)
            ->assertSee($activeAssignment->report->ticket_number)
            ->assertSee('Selesai');
    });
});

test('direktori dapat difilter berdasarkan keahlian wilayah kerja dan ketersediaan', function () {
    $supervisor = createMaintenanceOfficerDuskUser(UserRole::Supervisor, 'Supervisor Filter Dusk');
    $skill = FacilityCategory::factory()->create();
    $otherSkill = FacilityCategory::factory()->create();
    $location = Location::factory()->create();
    $otherLocation = Location::factory()->create();

    $matchingUser = User::factory()->create(['name' => 'Matching Officer Filter']);
    $wrongSkillUser = User::factory()->create(['name' => 'Wrong Skill Officer Filter']);
    $wrongLocationUser = User::factory()->create(['name' => 'Wrong Location Officer Filter']);
    $busyUser = User::factory()->create(['name' => 'Busy Officer Filter']);
    $matchingOfficer = MaintenanceOfficer::factory()->for($matchingUser)->create();
    $wrongSkillOfficer = MaintenanceOfficer::factory()->for($wrongSkillUser)->create();
    $wrongLocationOfficer = MaintenanceOfficer::factory()->for($wrongLocationUser)->create();
    $busyOfficer = MaintenanceOfficer::factory()->busy()->for($busyUser)->create();

    $matchingOfficer->skills()->attach($skill);
    $matchingOfficer->zones()->attach($location->id, ['area_zone_id' => null]);
    $wrongSkillOfficer->skills()->attach($otherSkill);
    $wrongSkillOfficer->zones()->attach($location->id, ['area_zone_id' => null]);
    $wrongLocationOfficer->skills()->attach($skill);
    $wrongLocationOfficer->zones()->attach($otherLocation->id, ['area_zone_id' => null]);
    $busyOfficer->skills()->attach($skill);
    $busyOfficer->zones()->attach($location->id, ['area_zone_id' => null]);

    $this->browse(function (Browser $browser) use (
        $supervisor,
        $skill,
        $location,
        $matchingUser,
        $wrongSkillUser,
        $wrongLocationUser,
        $busyUser,
    ): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.officers.index'))
            ->select('@officer-filter-skill', (string) $skill->id)
            ->clickAndWaitForReload('@officer-filter-submit')
            ->assertSee($matchingUser->name)
            ->assertSee($wrongLocationUser->name)
            ->assertSee($busyUser->name)
            ->assertDontSee($wrongSkillUser->name)
            ->visit(route('maintenance.officers.index'))
            ->select('@officer-filter-zone', (string) $location->id)
            ->clickAndWaitForReload('@officer-filter-submit')
            ->assertSee($matchingUser->name)
            ->assertSee($wrongSkillUser->name)
            ->assertSee($busyUser->name)
            ->assertDontSee($wrongLocationUser->name)
            ->visit(route('maintenance.officers.index'))
            ->select('@officer-filter-availability', OfficerAvailability::Available->value)
            ->clickAndWaitForReload('@officer-filter-submit')
            ->assertSee($matchingUser->name)
            ->assertSee($wrongSkillUser->name)
            ->assertSee($wrongLocationUser->name)
            ->assertDontSee($busyUser->name);
    });
});

test('soft delete menghilangkan petugas dari rekomendasi baru dan mempertahankan assignment lama', function () {
    $supervisor = createMaintenanceOfficerDuskUser(UserRole::Supervisor, 'Supervisor Delete Dusk');
    $technician = createMaintenanceOfficerDuskUser(UserRole::Technician, 'Technician Delete Dusk');
    $skill = FacilityCategory::factory()->create();
    $location = Location::factory()->create();
    $facility = Facility::factory()->create(['facility_category_id' => $skill->id]);
    $report = Report::factory()->verified()->create([
        'facility_id' => $facility->id,
        'location_id' => $location->id,
    ]);
    $officer = MaintenanceOfficer::factory()->for($technician)->create([
        'employee_code' => 'MNT-DUSK-DELETE-01',
    ]);
    $officer->skills()->attach($skill);
    $officer->zones()->attach($location->id, ['area_zone_id' => null]);
    $historicalAssignment = Assignment::factory()->completed()->create([
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
    ]);

    $this->browse(function (Browser $browser) use ($supervisor, $officer, $technician, $report): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.assignments.create', $report))
            ->assertSee($technician->name)
            ->visit(route('maintenance.officers.index'))
            ->waitForReload(function (Browser $browser) use ($officer): void {
                $browser->click('@officer-delete-'.$officer->id)
                    ->acceptDialog();
            })
            ->assertDontSee($technician->name)
            ->visit(route('maintenance.assignments.create', $report))
            ->assertDontSee($technician->name);
    });

    $this->assertSoftDeleted('maintenance_officers', ['id' => $officer->id]);
    $this->assertDatabaseHas('assignments', [
        'id' => $historicalAssignment->id,
        'officer_id' => $officer->id,
        'status' => AssignmentStatus::Completed->value,
    ]);
});

test('form menolak employee code yang sudah dipakai', function () {
    $supervisor = createMaintenanceOfficerDuskUser(UserRole::Supervisor, 'Supervisor Validation Dusk');
    $technician = createMaintenanceOfficerDuskUser(UserRole::Technician, 'Technician Validation Dusk');
    MaintenanceOfficer::factory()->create([
        'employee_code' => 'MNT-DUSK-DUPLICATE',
    ]);

    $this->browse(function (Browser $browser) use ($supervisor, $technician): void {
        $browser->loginAs($supervisor)
            ->visit(route('maintenance.officers.create'))
            ->select('#user_id', (string) $technician->id)
            ->type('#employee_code', 'MNT-DUSK-DUPLICATE')
            ->type('#max_active_tasks', '4')
            ->waitForReload(function (Browser $browser): void {
                $browser->press('Simpan Petugas');
            })
            ->assertSee('already been taken');
    });

    $this->assertDatabaseCount('maintenance_officers', 1);
});

test('teknisi menerima akses ditolak dan admin dapat membuka direktori petugas', function () {
    $technician = createMaintenanceOfficerDuskUser(UserRole::Technician, 'Technician RBAC Dusk');
    $admin = createMaintenanceOfficerDuskUser(UserRole::Admin, 'Admin RBAC Dusk');

    $this->browse(function (Browser $browser) use ($technician, $admin): void {
        $browser->loginAs($technician)
            ->visit(route('maintenance.officers.index'))
            ->assertSee('Akses ditolak')
            ->loginAs($admin)
            ->visit(route('maintenance.officers.index'))
            ->assertSee('Petugas Pemeliharaan');
    });
});
