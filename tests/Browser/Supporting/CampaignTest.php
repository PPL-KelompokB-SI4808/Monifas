<?php

use App\Enums\CampaignStatus;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\FacilityCategory;
use App\Models\MaintenanceCampaign;
use App\Models\Role;
use App\Models\User;
use App\Services\Supporting\Campaigns\CampaignService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;

uses(DatabaseTruncation::class);

function setCampaignDateRange(Browser $browser, string $startDate, string $endDate): void
{
    $browser->script([
        "document.querySelector('[dusk=\"campaign-start-date\"]').value = '{$startDate}';",
        "document.querySelector('[dusk=\"campaign-end-date\"]').value = '{$endDate}';",
    ]);
}

function createCampaignTestUsers(): array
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
        'name' => 'Admin Kampanye',
        'email' => 'admin.cmp@monifas.id',
        'role_id' => $adminRole->id,
        'is_active' => true,
    ]);

    $supervisor = User::factory()->create([
        'name' => 'Supervisor Kampanye',
        'email' => 'supervisor.cmp@monifas.id',
        'role_id' => $supervisorRole->id,
        'is_active' => true,
    ]);

    $technician = User::factory()->create([
        'name' => 'Teknisi Kampanye',
        'email' => 'technician.cmp@monifas.id',
        'role_id' => $technicianRole->id,
        'is_active' => true,
    ]);

    $pelapor = User::factory()->create([
        'name' => 'Pelapor Kampanye',
        'email' => 'pelapor.cmp@monifas.id',
        'role_id' => $facilityUserRole->id,
        'is_active' => true,
    ]);

    return compact('admin', 'supervisor', 'technician', 'pelapor');
}

test('admin dapat membuat kampanye tertaut gedung dan kategori serta validasi menolak end_date sebelum start_date', function () {
    $users = createCampaignTestUsers();
    $building = Building::factory()->create(['name' => 'Gedung Kuliah Bersama', 'is_active' => true]);
    $category = FacilityCategory::factory()->create(['name' => 'Sistem Pendingin', 'is_active' => true]);

    $startDate = now()->toDateString();
    $invalidEndDate = now()->subDays(2)->toDateString();
    $validEndDate = now()->addDays(7)->toDateString();

    $this->browse(function (Browser $browser) use ($users, $building, $category, $startDate, $invalidEndDate) {
        $browser->loginAs($users['admin'])
            ->visit(route('supporting.campaigns.index'))
            ->waitFor('@campaign-create-button')
            ->click('@campaign-create-button')
            ->waitFor('@campaign-form')
            ->type('@campaign-title', 'Edukasi Hemat Energi AC')
            ->select('@campaign-building', (string) $building->id)
            ->select('@campaign-category', (string) $category->id)
            ->type('@campaign-objective', 'Mengurangi pemborosan listrik pada jam non-operasional.')
            ->type('@campaign-content', 'Pastikan suhu AC diatur pada 24 derajat Celcius dan matikan sebelum meninggalkan ruangan.')
            ->type('@campaign-banner-path', 'campaigns/banners/edukasi-ac.jpg')
            ->select('@campaign-status', CampaignStatus::Active->value);

        // Negative path: end_date < start_date
        setCampaignDateRange($browser, $startDate, $invalidEndDate);

        $browser->click('@campaign-submit')
            ->waitFor('@campaign-error-end_date')
            ->assertPresent('@campaign-error-end_date');
    });

    $this->assertDatabaseMissing('maintenance_campaigns', [
        'title' => 'Edukasi Hemat Energi AC',
    ]);

    // Happy path: perbaiki periode valid dan simpan
    $this->browse(function (Browser $browser) use ($startDate, $validEndDate) {
        setCampaignDateRange($browser, $startDate, $validEndDate);

        $browser->click('@campaign-submit')
            ->waitFor('@campaign-flash-success')
            ->assertSeeIn('@campaign-flash-success', 'Kampanye edukasi berhasil dibuat.')
            ->assertSee('Edukasi Hemat Energi AC')
            ->assertSee('Gedung Kuliah Bersama')
            ->assertSee('Sistem Pendingin');
    });

    $this->assertDatabaseHas('maintenance_campaigns', [
        'title' => 'Edukasi Hemat Energi AC',
        'building_id' => $building->id,
        'facility_category_id' => $category->id,
        'banner_path' => 'campaigns/banners/edukasi-ac.jpg',
        'status' => CampaignStatus::Active->value,
        'created_by' => $users['admin']->id,
    ]);
});

test('admin dapat mengedit membatalkan dan menghapus soft-delete kampanye', function () {
    $users = createCampaignTestUsers();
    $building = Building::factory()->create(['name' => 'Gedung Perpustakaan', 'is_active' => true]);
    $category = FacilityCategory::factory()->create(['name' => 'Kelistrikan', 'is_active' => true]);

    $campaign = MaintenanceCampaign::factory()
        ->createdBy($users['admin'])
        ->forBuilding($building)
        ->forCategory($category)
        ->active()
        ->withBanner('campaigns/banners/listrik.jpg')
        ->create([
            'title' => 'Kampanye Awal Perpustakaan',
        ]);

    $this->browse(function (Browser $browser) use ($users, $campaign) {
        // 1. Edit kampanye
        $browser->loginAs($users['admin'])
            ->visit(route('supporting.campaigns.index'))
            ->waitFor("@campaign-edit-{$campaign->id}")
            ->click("@campaign-edit-{$campaign->id}")
            ->waitFor('@campaign-form')
            ->clear('@campaign-title')
            ->type('@campaign-title', 'Kampanye Perpustakaan Diperbarui')
            ->click('@campaign-submit')
            ->waitFor('@campaign-flash-success')
            ->assertSeeIn('@campaign-flash-success', 'Kampanye edukasi berhasil diperbarui.')
            ->assertSee('Kampanye Perpustakaan Diperbarui');

        // 2. Batalkan kampanye dari halaman detail
        $browser->click("@campaign-show-{$campaign->id}")
            ->waitFor('@campaign-show-cancel')
            ->click('@campaign-show-cancel')
            ->waitForDialog()
            ->acceptDialog()
            ->waitFor('@campaign-flash-success')
            ->assertSeeIn('@campaign-flash-success', 'Kampanye edukasi berhasil dibatalkan.')
            ->assertSeeIn("@campaign-card-status-{$campaign->id}", 'Dibatalkan');

        // 3. Soft-delete kampanye
        $browser->click("@campaign-delete-{$campaign->id}")
            ->waitForDialog()
            ->acceptDialog()
            ->waitFor('@campaign-flash-success')
            ->assertSeeIn('@campaign-flash-success', 'Kampanye edukasi berhasil dihapus.')
            ->assertMissing("@campaign-card-{$campaign->id}");
    });

    $this->assertDatabaseHas('maintenance_campaigns', [
        'id' => $campaign->id,
        'title' => 'Kampanye Perpustakaan Diperbarui',
        'status' => CampaignStatus::Cancelled->value,
    ]);

    $this->assertSoftDeleted('maintenance_campaigns', [
        'id' => $campaign->id,
    ]);
});

test('penayangan eksklusif gedung pada periode aktif serta kontrol akses rbac berjalan akurat', function () {
    $users = createCampaignTestUsers();
    $buildingA = Building::factory()->create(['name' => 'Gedung Teknik A', 'is_active' => true]);
    $buildingB = Building::factory()->create(['name' => 'Gedung Ekonomi B', 'is_active' => true]);
    $category = FacilityCategory::factory()->create(['name' => 'Sanitasi', 'is_active' => true]);

    $activeBuildingA = MaintenanceCampaign::factory()
        ->createdBy($users['admin'])
        ->forBuilding($buildingA)
        ->forCategory($category)
        ->active()
        ->create(['title' => 'Kampanye Aktif Gedung A']);

    $scheduledBuildingA = MaintenanceCampaign::factory()
        ->createdBy($users['admin'])
        ->forBuilding($buildingA)
        ->forCategory($category)
        ->scheduled()
        ->create(['title' => 'Kampanye Terjadwal Gedung A']);

    $endedBuildingA = MaintenanceCampaign::factory()
        ->createdBy($users['admin'])
        ->forBuilding($buildingA)
        ->forCategory($category)
        ->ended()
        ->create(['title' => 'Kampanye Berakhir Gedung A']);

    $activeBuildingB = MaintenanceCampaign::factory()
        ->createdBy($users['admin'])
        ->forBuilding($buildingB)
        ->forCategory($category)
        ->active()
        ->create(['title' => 'Kampanye Aktif Gedung B']);

    // Verifikasi scope aktif + filter gedung eksklusif
    $activeForBuildingA = app(CampaignService::class)
        ->filterCampaignsQuery(['building_id' => $buildingA->id, 'active_only' => true])
        ->pluck('id');

    expect($activeForBuildingA)->toContain($activeBuildingA->id);
    expect($activeForBuildingA)->not->toContain($scheduledBuildingA->id);
    expect($activeForBuildingA)->not->toContain($endedBuildingA->id);
    expect($activeForBuildingA)->not->toContain($activeBuildingB->id);

    $this->browse(function (Browser $browser) use ($users, $buildingA, $activeBuildingA, $activeBuildingB) {
        // Supervisor (read-only): dapat melihat daftar, memfilter gedung, dan membuka detail
        $browser->loginAs($users['supervisor'])
            ->visit(route('supporting.campaigns.index'))
            ->waitFor("@campaign-card-{$activeBuildingA->id}")
            ->assertMissing('@campaign-create-button')
            ->select('@campaign-filter-building', (string) $buildingA->id)
            ->click('@campaign-filter-submit')
            ->waitFor("@campaign-card-{$activeBuildingA->id}")
            ->assertMissing("@campaign-card-{$activeBuildingB->id}")
            ->click("@campaign-show-{$activeBuildingA->id}")
            ->waitFor('@campaign-show-title')
            ->assertSeeIn('@campaign-show-title', 'Kampanye Aktif Gedung A')
            ->assertMissing('@campaign-show-edit')
            ->assertMissing('@campaign-show-cancel')
            ->assertMissing('@campaign-show-delete');

        // RBAC: Supervisor ditolak di /create; Pelapor & Teknisi ditolak di /index
        $browser->visit(route('supporting.campaigns.create'))
            ->assertSee('403');

        $browser->loginAs($users['pelapor'])
            ->visit(route('supporting.campaigns.index'))
            ->assertSee('403');

        $browser->loginAs($users['technician'])
            ->visit(route('supporting.campaigns.index'))
            ->assertSee('403');
    });
});
