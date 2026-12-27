<?php

use App\Enums\OfficerAvailability;
use App\Enums\AssignmentStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Services\Maintenance\Assignments\AssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createOfficerSupervisor(): User
{
    $role = Role::create([
        'name' => 'Supervisor',
        'slug' => UserRole::Supervisor->value,
    ]);

    return User::factory()->create([
        'role_id' => $role->id,
    ]);
}

test('tamu diarahkan ke login saat membuka halaman daftar officer', function () {
    $response = $this->get(route('maintenance.officers.index'));

    $response->assertRedirect('/login');
});

test('pengguna non-supervisor ditolak saat membuka halaman officer', function () {
    $technicianRole = Role::create([
        'name' => 'Technician',
        'slug' => UserRole::Technician->value,
    ]);
    $technician = User::factory()->create([
        'role_id' => $technicianRole->id,
    ]);

    $response = $this->actingAs($technician)
        ->get(route('maintenance.officers.index'));

    $response->assertForbidden();
});

test('supervisor dapat membuka halaman daftar officer', function () {
    $supervisor = createOfficerSupervisor();

    $response = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.index'));

    $response->assertOk();
    $response->assertSee('Petugas Pemeliharaan');
});

test('supervisor dapat membuka halaman pembuatan officer', function () {
    $supervisor = createOfficerSupervisor();

    $response = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.create'));

    $response->assertOk();
    $response->assertSee('Tambah Petugas');
});

test('supervisor berhasil menyimpan officer', function () {
    $supervisor = createOfficerSupervisor();
    $user = User::factory()->create();

    $response = $this->actingAs($supervisor)
        ->post(route('maintenance.officers.store'), [
            'user_id' => $user->id,
            'employee_code' => 'MNT-CRUD-STORE-01',
            'specialization_notes' => 'Electrical systems',
            'availability_status' => OfficerAvailability::Available->value,
            'max_active_tasks' => 4,
            'is_active' => true,
        ]);

    $response->assertRedirect(route('maintenance.officers.index'));
    $response->assertSessionHas('status', 'Petugas pemeliharaan berhasil ditambahkan.');
    $this->assertDatabaseHas('maintenance_officers', [
        'user_id' => $user->id,
        'employee_code' => 'MNT-CRUD-STORE-01',
        'specialization_notes' => 'Electrical systems',
        'availability_status' => OfficerAvailability::Available->value,
        'max_active_tasks' => 4,
        'is_active' => true,
    ]);
});

test('store menolak data officer yang tidak valid', function () {
    $supervisor = createOfficerSupervisor();

    $response = $this->from(route('maintenance.officers.create'))
        ->actingAs($supervisor)
        ->post(route('maintenance.officers.store'), []);

    $response->assertRedirect(route('maintenance.officers.create'));
    $response->assertSessionHasErrors(['user_id', 'employee_code', 'max_active_tasks']);
    $this->assertDatabaseCount('maintenance_officers', 0);
});

test('supervisor dapat membuka halaman edit officer', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::create([
        'user_id' => User::factory()->create()->id,
        'employee_code' => 'MNT-CRUD-EDIT-01',
    ]);

    $response = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.edit', $officer));

    $response->assertOk();
    $response->assertSee('Edit Petugas');
});

test('supervisor berhasil memperbarui officer', function () {
    $supervisor = createOfficerSupervisor();
    $user = User::factory()->create();
    $officer = MaintenanceOfficer::create([
        'user_id' => $user->id,
        'employee_code' => 'MNT-CRUD-UPDATE-OLD',
    ]);

    $response = $this->actingAs($supervisor)
        ->put(route('maintenance.officers.update', $officer), [
            'user_id' => $user->id,
            'employee_code' => 'MNT-CRUD-UPDATE-NEW',
            'specialization_notes' => 'Updated specialization',
            'availability_status' => OfficerAvailability::Unavailable->value,
            'max_active_tasks' => 3,
            'is_active' => false,
        ]);

    $response->assertRedirect(route('maintenance.officers.index'));
    $response->assertSessionHas('status', 'Data petugas pemeliharaan berhasil diperbarui.');
    $this->assertDatabaseHas('maintenance_officers', [
        'id' => $officer->id,
        'user_id' => $user->id,
        'employee_code' => 'MNT-CRUD-UPDATE-NEW',
        'specialization_notes' => 'Updated specialization',
        'availability_status' => OfficerAvailability::Unavailable->value,
        'max_active_tasks' => 3,
        'is_active' => false,
    ]);
});

test('update menolak employee code yang sudah digunakan officer lain', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::create([
        'user_id' => User::factory()->create()->id,
        'employee_code' => 'MNT-CRUD-DUPLICATE-01',
    ]);
    $otherOfficer = MaintenanceOfficer::create([
        'user_id' => User::factory()->create()->id,
        'employee_code' => 'MNT-CRUD-DUPLICATE-02',
    ]);

    $response = $this->from(route('maintenance.officers.edit', $officer))
        ->actingAs($supervisor)
        ->put(route('maintenance.officers.update', $officer), [
            'user_id' => $officer->user_id,
            'employee_code' => $otherOfficer->employee_code,
            'max_active_tasks' => 5,
        ]);

    $response->assertRedirect(route('maintenance.officers.edit', $officer));
    $response->assertSessionHasErrors(['employee_code']);
    $this->assertDatabaseHas('maintenance_officers', [
        'id' => $officer->id,
        'employee_code' => 'MNT-CRUD-DUPLICATE-01',
    ]);
    $this->assertDatabaseHas('maintenance_officers', [
        'id' => $otherOfficer->id,
        'employee_code' => 'MNT-CRUD-DUPLICATE-02',
    ]);
});

test('supervisor berhasil menghapus officer secara soft delete', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::create([
        'user_id' => User::factory()->create()->id,
        'employee_code' => 'MNT-CRUD-DELETE-01',
    ]);

    $response = $this->actingAs($supervisor)
        ->delete(route('maintenance.officers.destroy', $officer));

    $response->assertRedirect(route('maintenance.officers.index'));
    $response->assertSessionHas('status', 'Petugas pemeliharaan berhasil dihapus.');
    $this->assertSoftDeleted('maintenance_officers', [
        'id' => $officer->id,
    ]);
});

test('supervisor dapat mengubah ketersediaan available menjadi unavailable', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::create([
        'user_id' => User::factory()->create()->id,
        'employee_code' => 'MNT-CRUD-TOGGLE-AVAILABLE',
        'availability_status' => OfficerAvailability::Available,
    ]);

    $response = $this->actingAs($supervisor)
        ->from(route('maintenance.officers.index'))
        ->patch(route('maintenance.officers.toggle-availability', $officer));

    $response->assertRedirect(route('maintenance.officers.index'));
    $response->assertSessionHas('status', 'Status ketersediaan petugas berhasil diubah.');
    $this->assertDatabaseHas('maintenance_officers', [
        'id' => $officer->id,
        'availability_status' => OfficerAvailability::Unavailable->value,
    ]);

    $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.index'))
        ->assertOk()
        ->assertSee('officer-availability-'.$officer->id, false)
        ->assertViewHas('officers', fn ($officers) => $officers->first()->availability_status === OfficerAvailability::Unavailable);
});

test('supervisor dapat mengubah ketersediaan unavailable menjadi available', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::create([
        'user_id' => User::factory()->create()->id,
        'employee_code' => 'MNT-CRUD-TOGGLE-UNAVAILABLE',
        'availability_status' => OfficerAvailability::Unavailable,
    ]);

    $response = $this->actingAs($supervisor)
        ->from(route('maintenance.officers.index'))
        ->patch(route('maintenance.officers.toggle-availability', $officer));

    $response->assertRedirect(route('maintenance.officers.index'));
    $response->assertSessionHas('status', 'Status ketersediaan petugas berhasil diubah.');
    $this->assertDatabaseHas('maintenance_officers', [
        'id' => $officer->id,
        'availability_status' => OfficerAvailability::Available->value,
    ]);
});

test('supervisor tidak mengubah status officer yang sedang busy saat toggle', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::create([
        'user_id' => User::factory()->create()->id,
        'employee_code' => 'MNT-CRUD-TOGGLE-BUSY',
        'availability_status' => OfficerAvailability::Busy,
    ]);

    $response = $this->actingAs($supervisor)
        ->from(route('maintenance.officers.index'))
        ->patch(route('maintenance.officers.toggle-availability', $officer));

    $response->assertRedirect(route('maintenance.officers.index'));
    $this->assertDatabaseHas('maintenance_officers', [
        'id' => $officer->id,
        'availability_status' => OfficerAvailability::Busy->value,
    ]);
});

test('supervisor dapat memilih keahlian dan wilayah saat membuat officer dan keduanya tersimpan pada pivot', function () {
    $supervisor = createOfficerSupervisor();
    $user = User::factory()->create();
    $skill = FacilityCategory::factory()->create();
    $location = Location::factory()->create();

    $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.create'))
        ->assertOk()
        ->assertSee('officer-skill-ids', false)
        ->assertSee('officer-zone-ids', false)
        ->assertSee($skill->name)
        ->assertSee($location->name);

    $response = $this->actingAs($supervisor)
        ->post(route('maintenance.officers.store'), [
            'user_id' => $user->id,
            'employee_code' => 'MNT-SYNC-CREATE-01',
            'availability_status' => OfficerAvailability::Available->value,
            'max_active_tasks' => 4,
            'is_active' => true,
            'skill_ids' => [$skill->id],
            'zone_ids' => [$location->id],
        ]);

    $response->assertRedirect(route('maintenance.officers.index'));
    $officer = MaintenanceOfficer::query()->where('employee_code', 'MNT-SYNC-CREATE-01')->firstOrFail();
    $this->assertDatabaseHas('maintenance_officer_skills', [
        'maintenance_officer_id' => $officer->id,
        'facility_category_id' => $skill->id,
    ]);
    $this->assertDatabaseHas('maintenance_officer_zones', [
        'maintenance_officer_id' => $officer->id,
        'location_id' => $location->id,
        'area_zone_id' => null,
    ]);
});

test('supervisor dapat mengganti keahlian dan wilayah kerja officer', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::factory()->create();
    $oldSkill = FacilityCategory::factory()->create();
    $newSkill = FacilityCategory::factory()->create();
    $oldLocation = Location::factory()->create();
    $newLocation = Location::factory()->create();
    $officer->skills()->attach($oldSkill);
    $officer->zones()->attach($oldLocation->id, ['area_zone_id' => null]);

    $response = $this->actingAs($supervisor)
        ->put(route('maintenance.officers.update', $officer), [
            'user_id' => $officer->user_id,
            'employee_code' => $officer->employee_code,
            'availability_status' => OfficerAvailability::Available->value,
            'max_active_tasks' => 5,
            'is_active' => true,
            'skill_ids' => [$newSkill->id],
            'zone_ids' => [$newLocation->id],
        ]);

    $response->assertRedirect(route('maintenance.officers.index'));
    $this->assertDatabaseHas('maintenance_officer_skills', [
        'maintenance_officer_id' => $officer->id,
        'facility_category_id' => $newSkill->id,
    ]);
    $this->assertDatabaseMissing('maintenance_officer_skills', [
        'maintenance_officer_id' => $officer->id,
        'facility_category_id' => $oldSkill->id,
    ]);
    $this->assertDatabaseHas('maintenance_officer_zones', [
        'maintenance_officer_id' => $officer->id,
        'location_id' => $newLocation->id,
        'area_zone_id' => null,
    ]);
    $this->assertDatabaseMissing('maintenance_officer_zones', [
        'maintenance_officer_id' => $officer->id,
        'location_id' => $oldLocation->id,
    ]);
});

test('store menolak daftar keahlian dan wilayah yang tidak valid', function () {
    $supervisor = createOfficerSupervisor();
    $user = User::factory()->create();

    $response = $this->from(route('maintenance.officers.create'))
        ->actingAs($supervisor)
        ->post(route('maintenance.officers.store'), [
            'user_id' => $user->id,
            'employee_code' => 'MNT-SYNC-INVALID-01',
            'max_active_tasks' => 3,
            'skill_ids' => 'invalid',
            'zone_ids' => [999999],
        ]);

    $response->assertRedirect(route('maintenance.officers.create'));
    $response->assertSessionHasErrors(['skill_ids', 'zone_ids.0']);
    $this->assertDatabaseMissing('maintenance_officers', [
        'employee_code' => 'MNT-SYNC-INVALID-01',
    ]);
});

test('admin dapat mengakses direktori officer melalui otorisasi global', function () {
    $adminRole = Role::create([
        'name' => 'Administrator',
        'slug' => UserRole::Admin->value,
    ]);
    $admin = User::factory()->create(['role_id' => $adminRole->id]);

    $response = $this->withoutVite()
        ->actingAs($admin)
        ->get(route('maintenance.officers.index'));

    $response->assertOk();
});

test('detail officer menampilkan profil keahlian wilayah dan riwayat terbaru termasuk tugas selesai', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::factory()->create();
    $skill = FacilityCategory::factory()->create();
    $location = Location::factory()->create();
    $officer->skills()->attach($skill);
    $officer->zones()->attach($location->id, ['area_zone_id' => null]);
    $olderAssignment = Assignment::factory()->completed()->create([
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
    ]);
    $newerAssignment = Assignment::factory()->assigned()->create([
        'officer_id' => $officer->id,
        'assigned_by' => $supervisor->id,
    ]);
    $olderAssignment->created_at = now()->subDay();
    $olderAssignment->save();
    $newerAssignment->created_at = now();
    $newerAssignment->save();

    $response = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.show', $officer));

    $response->assertOk()
        ->assertSee($officer->user->name)
        ->assertSee($skill->name)
        ->assertSee($location->name)
        ->assertSee($olderAssignment->report->ticket_number)
        ->assertSee($newerAssignment->report->ticket_number)
        ->assertSee('Selesai')
        ->assertViewHas('history', fn ($history) => $history->getCollection()->modelKeys() === [
            $newerAssignment->id,
            $olderAssignment->id,
        ]);
});

test('daftar officer difilter bersama berdasarkan keahlian wilayah dan ketersediaan', function () {
    $supervisor = createOfficerSupervisor();
    $skill = FacilityCategory::factory()->create();
    $otherSkill = FacilityCategory::factory()->create();
    $location = Location::factory()->create();
    $otherLocation = Location::factory()->create();
    $matchingOfficer = MaintenanceOfficer::factory()->create();
    $wrongSkill = MaintenanceOfficer::factory()->create();
    $wrongLocation = MaintenanceOfficer::factory()->create();
    $wrongAvailability = MaintenanceOfficer::factory()->busy()->create();
    $matchingOfficer->skills()->attach($skill);
    $matchingOfficer->zones()->attach($location->id, ['area_zone_id' => null]);
    $wrongSkill->skills()->attach($otherSkill);
    $wrongSkill->zones()->attach($location->id, ['area_zone_id' => null]);
    $wrongLocation->skills()->attach($skill);
    $wrongLocation->zones()->attach($otherLocation->id, ['area_zone_id' => null]);
    $wrongAvailability->skills()->attach($skill);
    $wrongAvailability->zones()->attach($location->id, ['area_zone_id' => null]);

    $response = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.index', [
            'skill_id' => $skill->id,
            'zone_id' => $location->id,
            'availability_status' => OfficerAvailability::Available->value,
        ]));

    $response->assertOk()
        ->assertViewHas('officers', fn ($officers) => $officers->getCollection()->modelKeys() === [$matchingOfficer->id])
        ->assertViewHas('filters', [
            'skill_id' => (string) $skill->id,
            'zone_id' => (string) $location->id,
            'availability_status' => OfficerAvailability::Available->value,
        ]);
});

test('filter menolak status ketersediaan yang tidak dikenal', function () {
    $supervisor = createOfficerSupervisor();

    $response = $this->from(route('maintenance.officers.index'))
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.index', [
            'skill_id' => 999999,
            'zone_id' => 999999,
            'availability_status' => 'offline',
        ]));

    $response->assertRedirect(route('maintenance.officers.index'));
    $response->assertSessionHasErrors(['skill_id', 'zone_id', 'availability_status']);
});

test('riwayat assignment dipaginasi dengan ukuran halaman lima belas', function () {
    $supervisor = createOfficerSupervisor();
    $officer = MaintenanceOfficer::factory()->create();
    $assignments = Assignment::factory()
        ->count(16)
        ->create([
            'officer_id' => $officer->id,
            'assigned_by' => $supervisor->id,
        ]);

    foreach ($assignments as $index => $assignment) {
        $assignment->created_at = now()->subDays($index);
        $assignment->save();
    }

    $response = $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('maintenance.officers.show', [$officer, 'page' => 2]));

    $response->assertOk()
        ->assertViewHas('history', fn ($history) => $history->total() === 16
            && $history->perPage() === 15
            && $history->count() === 1);
});

test('petugas nonaktif dan soft deleted tidak muncul dalam rekomendasi penugasan', function () {
    $report = Report::factory()->verified()->create();
    $category = FacilityCategory::query()->findOrFail($report->facility->facility_category_id);
    $eligibleOfficer = MaintenanceOfficer::factory()->create();
    $inactiveOfficer = MaintenanceOfficer::factory()->inactive()->create();
    $deletedOfficer = MaintenanceOfficer::factory()->create();

    foreach ([$eligibleOfficer, $inactiveOfficer, $deletedOfficer] as $officer) {
        $officer->skills()->attach($category);
        $officer->zones()->attach($report->location_id, ['area_zone_id' => null]);
    }

    $deletedOfficer->delete();

    $recommendedOfficers = app(AssignmentService::class)->recommendOfficersForReport($report);

    expect($recommendedOfficers->modelKeys())->toBe([$eligibleOfficer->id]);
});
