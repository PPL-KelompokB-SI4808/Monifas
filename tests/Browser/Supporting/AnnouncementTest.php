<?php

use App\Enums\AnnouncementStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Building;
use App\Models\Role;
use App\Models\User;
use App\Services\Supporting\Announcements\AnnouncementService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

function setAnnouncementDateRange(Browser $browser, string $publishAt, string $expiresAt): void
{
    $browser->script([
        "document.querySelector('[dusk=\"announcement-publish-at\"]').value = '{$publishAt}';",
        "document.querySelector('[dusk=\"announcement-expires-at\"]').value = '{$expiresAt}';",
    ]);
}

function createRoleAndUsers(): array
{
    $adminRole = Role::firstOrCreate(
        ['slug' => UserRole::Admin->value],
        ['name' => 'Administrator', 'description' => 'Akses penuh ke seluruh sistem']
    );

    $supervisorRole = Role::firstOrCreate(
        ['slug' => UserRole::Supervisor->value],
        ['name' => 'Supervisor', 'description' => 'Pengawas operasional']
    );

    $technicianRole = Role::firstOrCreate(
        ['slug' => UserRole::Technician->value],
        ['name' => 'Teknisi Lapangan', 'description' => 'Petugas pemeliharaan fisik']
    );

    $facilityUserRole = Role::firstOrCreate(
        ['slug' => UserRole::FacilityUser->value],
        ['name' => 'Pengguna Fasilitas', 'description' => 'Penghuni / Pelapor']
    );

    $admin = User::factory()->create([
        'name' => 'Admin Dusk',
        'email' => 'admin.dusk@monifas.id',
        'role_id' => $adminRole->id,
        'is_active' => true,
    ]);

    $supervisor = User::factory()->create([
        'name' => 'Supervisor Dusk',
        'email' => 'supervisor.dusk@monifas.id',
        'role_id' => $supervisorRole->id,
        'is_active' => true,
    ]);

    $technician = User::factory()->create([
        'name' => 'Teknisi Dusk',
        'email' => 'technician.dusk@monifas.id',
        'role_id' => $technicianRole->id,
        'is_active' => true,
    ]);

    $pelapor = User::factory()->create([
        'name' => 'Pelapor Dusk',
        'email' => 'pelapor.dusk@monifas.id',
        'role_id' => $facilityUserRole->id,
        'is_active' => true,
    ]);

    return compact('admin', 'supervisor', 'technician', 'pelapor');
}

test('admin dapat membuat pengumuman published untuk role dan gedung target serta langsung tayang ke target', function () {
    $users = createRoleAndUsers();
    $building = Building::factory()->create(['name' => 'Gedung Teknik Sipil', 'code' => 'GTS-01']);

    $publishAt = now()->subMinutes(5)->format('Y-m-d\TH:i');
    $expiresAt = now()->addDays(3)->format('Y-m-d\TH:i');

    $this->browse(function (Browser $browser) use ($users, $building, $publishAt, $expiresAt) {
        $browser->loginAs($users['admin'])
            ->visit(route('supporting.announcements.index'))
            ->waitFor('@announcement-create-button')
            ->click('@announcement-create-button')
            ->waitFor('@announcement-form')
            ->type('@announcement-title', 'Pemadaman Listrik Gedung Teknik')
            ->select('@announcement-category', 'Pemeliharaan Rutin')
            ->select('@announcement-status', AnnouncementStatus::Published->value)
            ->type('@announcement-content', 'Pemadaman listrik terjadwal untuk perawatan panel utama.')
            ->select('@announcement-target-role', UserRole::FacilityUser->value)
            ->select('@announcement-target-building', (string) $building->id);

        setAnnouncementDateRange($browser, $publishAt, $expiresAt);

        $browser->click('@announcement-submit')
            ->waitFor('@announcement-flash-success')
            ->assertSeeIn('@announcement-flash-success', 'Pengumuman berhasil dibuat.')
            ->assertSee('Pemadaman Listrik Gedung Teknik')
            ->assertSee('Published')
            ->assertSee('Facility User')
            ->assertSee('Gedung Teknik Sipil');
    });

    $this->assertDatabaseHas('announcements', [
        'title' => 'Pemadaman Listrik Gedung Teknik',
        'category' => 'Pemeliharaan Rutin',
        'target_role' => UserRole::FacilityUser->value,
        'target_building_id' => $building->id,
        'status' => AnnouncementStatus::Published->value,
        'created_by' => $users['admin']->id,
    ]);

    $activeFeed = Announcement::activeForUser($users['pelapor'])->pluck('title');
    expect($activeFeed)->toContain('Pemadaman Listrik Gedung Teknik');

    $bannerFeed = app(AnnouncementService::class)->getActiveBannersForUser($users['pelapor'])->pluck('title');
    expect($bannerFeed)->toContain('Pemadaman Listrik Gedung Teknik');
});

test('pengumuman scheduled masa depan dan kedaluwarsa tidak tampil bagi pelapor sedangkan yang aktif tampil lengkap sampai detail', function () {
    $users = createRoleAndUsers();
    $building = Building::factory()->create(['name' => 'Gedung Rektorat', 'code' => 'REK-01']);

    $activeAnnouncement = Announcement::factory()
        ->createdBy($users['admin'])
        ->published()
        ->forRole(UserRole::FacilityUser)
        ->forBuilding($building)
        ->create([
            'title' => 'Pengumuman Aktif Gedung Rektorat',
            'content' => 'Layanan air bersih berjalan normal setelah perbaikan pipa.',
            'category' => 'Informasi Umum',
        ]);

    $scheduledAnnouncement = Announcement::factory()
        ->createdBy($users['admin'])
        ->scheduled()
        ->forRole(UserRole::FacilityUser)
        ->create([
            'title' => 'Pengumuman Terjadwal Masa Depan',
        ]);

    $expiredArchived = Announcement::factory()
        ->createdBy($users['admin'])
        ->expired()
        ->forRole(UserRole::FacilityUser)
        ->create([
            'title' => 'Pengumuman Kedaluwarsa Arsip',
        ]);

    $expiredPublished = Announcement::factory()
        ->createdBy($users['admin'])
        ->expiredPublished()
        ->forRole(UserRole::FacilityUser)
        ->create([
            'title' => 'Pengumuman Kedaluwarsa Belum Diarsip',
        ]);

    $pelaporFeed = Announcement::activeForUser($users['pelapor'])->pluck('id');
    expect($pelaporFeed)->toContain($activeAnnouncement->id);
    expect($pelaporFeed)->not->toContain($scheduledAnnouncement->id);
    expect($pelaporFeed)->not->toContain($expiredArchived->id);
    expect($pelaporFeed)->not->toContain($expiredPublished->id);

    $this->browse(function (Browser $browser) use ($users, $activeAnnouncement) {
        $browser->loginAs($users['supervisor'])
            ->visit(route('supporting.announcements.index'))
            ->waitFor("@announcement-row-{$activeAnnouncement->id}")
            ->assertMissing('@announcement-create-button')
            ->assertMissing("@announcement-edit-{$activeAnnouncement->id}")
            ->assertMissing("@announcement-archive-{$activeAnnouncement->id}")
            ->assertMissing("@announcement-delete-{$activeAnnouncement->id}")
            ->click("@announcement-show-{$activeAnnouncement->id}")
            ->waitFor('@announcement-show-title')
            ->assertSeeIn('@announcement-show-title', 'Pengumuman Aktif Gedung Rektorat')
            ->assertSeeIn('@announcement-show-content', 'Layanan air bersih berjalan normal setelah perbaikan pipa.')
            ->assertSeeIn('@announcement-show-status', 'Published')
            ->assertSee('Facility User')
            ->assertSee('Gedung Rektorat')
            ->assertMissing('@announcement-show-edit')
            ->assertMissing('@announcement-show-archive')
            ->assertMissing('@announcement-show-delete');
    });
});

test('validasi menolak pembuatan pengumuman ketika expires_at kurang dari atau sama dengan publish_at', function () {
    $users = createRoleAndUsers();

    $publishAt = now()->addDays(5)->format('Y-m-d\TH:i');
    $expiresBefore = now()->addDays(2)->format('Y-m-d\TH:i');

    $this->browse(function (Browser $browser) use ($users, $publishAt, $expiresBefore) {
        $browser->loginAs($users['admin'])
            ->visit(route('supporting.announcements.create'))
            ->waitFor('@announcement-form')
            ->type('@announcement-title', 'Pengumuman Tanggal Tidak Valid')
            ->select('@announcement-category', 'Informasi Umum')
            ->type('@announcement-content', 'Konten uji validasi tanggal berakhir.')
            ->select('@announcement-status', AnnouncementStatus::Published->value);

        setAnnouncementDateRange($browser, $publishAt, $expiresBefore);

        $browser->click('@announcement-submit')
            ->waitFor('@announcement-error-expires_at')
            ->assertSeeIn('@announcement-error-expires_at', 'Waktu berakhir harus berada setelah waktu tayang.');

        // Uji juga kasus expires_at sama persis dengan publish_at
        setAnnouncementDateRange($browser, $publishAt, $publishAt);

        $browser->click('@announcement-submit')
            ->waitFor('@announcement-error-expires_at')
            ->assertSeeIn('@announcement-error-expires_at', 'Waktu berakhir harus berada setelah waktu tayang.');
    });

    $this->assertDatabaseMissing('announcements', [
        'title' => 'Pengumuman Tanggal Tidak Valid',
    ]);
});

test('admin dapat mengedit membatalkan mengarsipkan dan menghapus soft-delete pengumuman sehingga tidak tampil ke target', function () {
    $users = createRoleAndUsers();

    $editableAnnouncement = Announcement::factory()
        ->createdBy($users['admin'])
        ->published()
        ->forRole(UserRole::FacilityUser)
        ->create([
            'title' => 'Pengumuman Awal Untuk Edit',
            'content' => 'Konten awal sebelum diperbarui.',
        ]);

    $archivableAnnouncement = Announcement::factory()
        ->createdBy($users['admin'])
        ->published()
        ->forRole(UserRole::FacilityUser)
        ->create([
            'title' => 'Pengumuman Untuk Arsip Dan Hapus',
            'content' => 'Konten pengumuman yang akan diarsipkan lalu dihapus.',
        ]);

    $this->browse(function (Browser $browser) use ($users, $editableAnnouncement, $archivableAnnouncement) {
        // 1. Edit & Batalkan (Cancelled)
        $browser->loginAs($users['admin'])
            ->visit(route('supporting.announcements.index'))
            ->waitFor("@announcement-edit-{$editableAnnouncement->id}")
            ->click("@announcement-edit-{$editableAnnouncement->id}")
            ->waitFor('@announcement-form')
            ->clear('@announcement-title')
            ->type('@announcement-title', 'Pengumuman Dibatalkan Admin')
            ->select('@announcement-status', AnnouncementStatus::Cancelled->value)
            ->click('@announcement-submit')
            ->waitFor('@announcement-flash-success')
            ->assertSeeIn('@announcement-flash-success', 'Pengumuman berhasil diperbarui.')
            ->assertSee('Pengumuman Dibatalkan Admin')
            ->assertSeeIn("@announcement-status-badge-{$editableAnnouncement->id}", 'Cancelled');

        // 2. Arsipkan (Archived)
        $browser->waitFor("@announcement-archive-{$archivableAnnouncement->id}")
            ->click("@announcement-archive-{$archivableAnnouncement->id}")
            ->waitForDialog()
            ->acceptDialog()
            ->waitFor('@announcement-flash-success')
            ->assertSeeIn('@announcement-flash-success', 'Pengumuman berhasil diarsipkan.')
            ->assertSeeIn("@announcement-status-badge-{$archivableAnnouncement->id}", 'Archived');

        // 3. Soft-Delete
        $browser->waitFor("@announcement-delete-{$archivableAnnouncement->id}")
            ->click("@announcement-delete-{$archivableAnnouncement->id}")
            ->waitForDialog()
            ->acceptDialog()
            ->waitFor('@announcement-flash-success')
            ->assertSeeIn('@announcement-flash-success', 'Pengumuman berhasil dihapus.')
            ->assertMissing("@announcement-row-{$archivableAnnouncement->id}");
    });

    $this->assertDatabaseHas('announcements', [
        'id' => $editableAnnouncement->id,
        'title' => 'Pengumuman Dibatalkan Admin',
        'status' => AnnouncementStatus::Cancelled->value,
    ]);

    $this->assertDatabaseHas('announcements', [
        'id' => $archivableAnnouncement->id,
        'status' => AnnouncementStatus::Archived->value,
    ]);

    $this->assertSoftDeleted('announcements', [
        'id' => $archivableAnnouncement->id,
    ]);

    $pelaporFeed = Announcement::activeForUser($users['pelapor'])->pluck('id');
    expect($pelaporFeed)->not->toContain($editableAnnouncement->id);
    expect($pelaporFeed)->not->toContain($archivableAnnouncement->id);
});

test('isolasi target role dan kontrol akses rbac berjalan sesuai hak akses', function () {
    $users = createRoleAndUsers();
    $buildingA = Building::factory()->create(['name' => 'Gedung Laboratorium', 'code' => 'LAB-01']);
    $buildingB = Building::factory()->create(['name' => 'Gedung Asrama', 'code' => 'ASR-01']);

    $techAnnouncement = Announcement::factory()
        ->createdBy($users['admin'])
        ->published()
        ->forRole(UserRole::Technician)
        ->forBuilding($buildingA)
        ->create([
            'title' => 'Instruksi Kalibrasi Khusus Teknisi',
        ]);

    $pelaporAnnouncement = Announcement::factory()
        ->createdBy($users['admin'])
        ->published()
        ->forRole(UserRole::FacilityUser)
        ->forBuilding($buildingB)
        ->create([
            'title' => 'Pemberitahuan Penghuni Asrama',
        ]);

    $globalAnnouncement = Announcement::factory()
        ->createdBy($users['admin'])
        ->published()
        ->create([
            'title' => 'Pengumuman Global Kampus',
            'target_role' => null,
            'target_building_id' => null,
        ]);

    // Isolasi data berdasarkan target_role
    $technicianFeed = Announcement::activeForUser($users['technician'])->pluck('id');
    expect($technicianFeed)->toContain($techAnnouncement->id);
    expect($technicianFeed)->toContain($globalAnnouncement->id);
    expect($technicianFeed)->not->toContain($pelaporAnnouncement->id);

    $pelaporFeed = Announcement::activeForUser($users['pelapor'])->pluck('id');
    expect($pelaporFeed)->toContain($pelaporAnnouncement->id);
    expect($pelaporFeed)->toContain($globalAnnouncement->id);
    expect($pelaporFeed)->not->toContain($techAnnouncement->id);

    // RBAC: Pelapor dan Teknisi tidak boleh mengakses halaman manajemen pengumuman (403)
    $this->browse(function (Browser $browser) use ($users) {
        $browser->loginAs($users['pelapor'])
            ->visit(route('supporting.announcements.index'))
            ->assertSee('403');

        $browser->loginAs($users['technician'])
            ->visit(route('supporting.announcements.index'))
            ->assertSee('403');

        $browser->loginAs($users['supervisor'])
            ->visit(route('supporting.announcements.create'))
            ->assertSee('403');
    });
});
