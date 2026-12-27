<?php

namespace Tests\Browser\LocationAndCategory;

use App\Enums\UserRole;
use App\Models\Building;
use App\Models\DamageCategory;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class MasterCategoryTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * UAT-LCT-02-01 & Negative Path:
     * Admin menambah kategori fasilitas (Listrik, Plumbing, HVAC, Sipil) dan klasifikasi kerusakan (severity_hint),
     * mengubah data, serta uji validasi field wajib kosong & kode duplikat.
     */
    public function test_admin_can_manage_facility_and_damage_categories_with_validation(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $this->browse(function (Browser $browser) use ($admin) {
            // 1. Admin menambah kategori fasilitas via preset & input manual
            $browser->loginAs($admin)
                ->visit(route('location-and-category.facility-categories.create'))
                ->waitFor('@fc-form')
                ->click('@fc-preset-0')
                ->pause(150)
                ->clear('@fc-code')
                ->type('@fc-code', 'FC-LISTRIK-01')
                ->clear('@fc-name')
                ->type('@fc-name', 'Listrik')
                ->click('@fc-submit')
                ->waitForLocation(route('location-and-category.facility-categories.index'))
                ->assertSeeIn('@fc-flash-success', 'Kategori fasilitas berhasil ditambahkan.')
                ->assertSee('FC-LISTRIK-01')
                ->assertSee('Listrik');

            foreach ([
                ['FC-PLUMB-01', 'Plumbing', 'Instalasi perpipaan dan sanitasi'],
                ['FC-HVAC-01', 'HVAC', 'Sistem tata udara dan pendingin ruangan'],
                ['FC-SIPIL-01', 'Sipil', 'Struktur bangunan sipil'],
            ] as [$code, $name, $desc]) {
                $browser->click('@fc-create-btn')
                    ->waitForLocation(route('location-and-category.facility-categories.create'))
                    ->waitFor('@fc-form')
                    ->type('@fc-code', $code)
                    ->type('@fc-name', $name)
                    ->type('@fc-description', $desc)
                    ->click('@fc-submit')
                    ->waitForLocation(route('location-and-category.facility-categories.index'))
                    ->assertSeeIn('@fc-flash-success', 'Kategori fasilitas berhasil ditambahkan.')
                    ->assertSee($code);
            }

            // 2. Uji validasi field wajib kosong & kode duplikat pada FacilityCategory
            $browser->visit(route('location-and-category.facility-categories.create'))
                ->waitFor('@fc-form')
                ->script("document.querySelector('[dusk=\"fc-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->clear('@fc-code')
                ->clear('@fc-name')
                ->click('@fc-submit')
                ->waitFor('@fc-error-code')
                ->assertPresent('@fc-error-name');

            $browser->script("document.querySelector('[dusk=\"fc-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->type('@fc-code', 'FC-LISTRIK-01')
                ->type('@fc-name', 'Listrik Duplikat')
                ->click('@fc-submit')
                ->waitFor('@fc-error-code');

            // 3. Admin menambah klasifikasi kerusakan dengan severity_hint (pilihan cepat)
            $browser->visit(route('location-and-category.damage-categories.create'))
                ->waitFor('@dc-form')
                ->type('@dc-code', 'DC-ELEC-01')
                ->type('@dc-name', 'Korsleting Panel Utama')
                ->click('@dc-severity-urgent')
                ->type('@dc-description', 'Kerusakan kelistrikan berisiko tinggi')
                ->click('@dc-submit')
                ->waitForLocation(route('location-and-category.damage-categories.index'))
                ->assertSeeIn('@dc-flash-success', 'Kategori kerusakan berhasil ditambahkan.')
                ->assertSee('DC-ELEC-01')
                ->assertSee('Korsleting Panel Utama')
                ->assertSee('Memerlukan Penanganan Segera');

            // 4. Uji validasi field wajib kosong & kode duplikat pada DamageCategory
            $browser->visit(route('location-and-category.damage-categories.create'))
                ->waitFor('@dc-form')
                ->script("document.querySelector('[dusk=\"dc-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->clear('@dc-code')
                ->clear('@dc-name')
                ->click('@dc-submit')
                ->waitFor('@dc-error-code')
                ->assertPresent('@dc-error-name');

            $browser->script("document.querySelector('[dusk=\"dc-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->type('@dc-code', 'DC-ELEC-01')
                ->type('@dc-name', 'Kerusakan Duplikat')
                ->click('@dc-submit')
                ->waitFor('@dc-error-code');
        });

        $this->assertDatabaseHas('facility_categories', [
            'code' => 'FC-LISTRIK-01',
            'name' => 'Listrik',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('facility_categories', ['code' => 'FC-PLUMB-01', 'name' => 'Plumbing']);
        $this->assertDatabaseHas('facility_categories', ['code' => 'FC-HVAC-01', 'name' => 'HVAC']);
        $this->assertDatabaseHas('facility_categories', ['code' => 'FC-SIPIL-01', 'name' => 'Sipil']);
        $this->assertDatabaseMissing('facility_categories', ['name' => 'Listrik Duplikat']);

        $this->assertDatabaseHas('damage_categories', [
            'code' => 'DC-ELEC-01',
            'name' => 'Korsleting Panel Utama',
            'severity_hint' => 'Memerlukan Penanganan Segera',
            'is_active' => 1,
        ]);
        $this->assertDatabaseMissing('damage_categories', ['name' => 'Kerusakan Duplikat']);
    }

    /**
     * UAT-LCT-02-02: Uji pencarian & penyaringan kedua jenis kategori oleh Admin dan role read-only (Supervisor),
     * serta isolasi RBAC Pelapor (FacilityUser).
     */
    public function test_admin_and_read_only_user_can_search_and_filter_categories_while_reporter_is_isolated(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();

        $fcActive = FacilityCategory::factory()->create([
            'code' => 'FC-ACT-01',
            'name' => 'Kelistrikan Gedung',
            'is_active' => true,
        ]);
        $fcInactive = FacilityCategory::factory()->inactive()->create([
            'code' => 'FC-OFF-02',
            'name' => 'Peralatan Nonaktif',
        ]);

        $dcUrgent = DamageCategory::factory()->create([
            'code' => 'DC-URG-01',
            'name' => 'Kebocoran Pipa Utama',
            'severity_hint' => 'Memerlukan Penanganan Segera',
            'is_active' => true,
        ]);
        $dcDefer = DamageCategory::factory()->inactive()->create([
            'code' => 'DC-DEF-02',
            'name' => 'Cat Dinding Terkelupas',
            'severity_hint' => 'Dapat Ditunda',
        ]);

        // 1. Admin menguji pencarian & filter pada kedua jenis kategori
        $this->browse(function (Browser $browser) use ($admin, $fcActive, $fcInactive, $dcUrgent, $dcDefer) {
            $browser->loginAs($admin)
                ->visit(route('location-and-category.facility-categories.index'))
                ->waitFor('@fc-filter-search')
                ->type('@fc-filter-search', 'Kelistrikan')
                ->click('@fc-filter-submit')
                ->waitUntilMissing("@fc-row-{$fcInactive->id}")
                ->assertPresent("@fc-row-{$fcActive->id}")
                ->click('@fc-filter-reset')
                ->waitFor('@fc-filter-status')
                ->select('@fc-filter-status', '0')
                ->click('@fc-filter-submit')
                ->waitUntilMissing("@fc-row-{$fcActive->id}")
                ->assertPresent("@fc-row-{$fcInactive->id}");

            $browser->visit(route('location-and-category.damage-categories.index'))
                ->waitFor('@dc-filter-search')
                ->type('@dc-filter-search', 'Kebocoran Pipa')
                ->click('@dc-filter-submit')
                ->waitUntilMissing("@dc-row-{$dcDefer->id}")
                ->assertPresent("@dc-row-{$dcUrgent->id}")
                ->click('@dc-filter-reset')
                ->waitFor('@dc-filter-severity')
                ->select('@dc-filter-severity', 'Dapat Ditunda')
                ->select('@dc-filter-status', '0')
                ->click('@dc-filter-submit')
                ->waitUntilMissing("@dc-row-{$dcUrgent->id}")
                ->assertPresent("@dc-row-{$dcDefer->id}");
        });

        // 2. Role read-only (Supervisor) dapat mencari & memfilter tanpa tombol CRUD
        $this->browse(function (Browser $browser) use ($supervisor, $fcActive, $fcInactive, $dcUrgent, $dcDefer) {
            $browser->loginAs($supervisor)
                ->visit(route('location-and-category.facility-categories.index'))
                ->waitFor('@fc-filter-search')
                ->assertMissing('@fc-create-btn')
                ->assertMissing("@fc-edit-{$fcActive->id}")
                ->assertMissing("@fc-delete-{$fcActive->id}")
                ->type('@fc-filter-search', 'Kelistrikan')
                ->click('@fc-filter-submit')
                ->waitUntilMissing("@fc-row-{$fcInactive->id}")
                ->assertPresent("@fc-row-{$fcActive->id}");

            $browser->visit(route('location-and-category.damage-categories.index'))
                ->waitFor('@dc-filter-search')
                ->assertMissing('@dc-create-btn')
                ->assertMissing("@dc-edit-{$dcUrgent->id}")
                ->assertMissing("@dc-delete-{$dcUrgent->id}")
                ->select('@dc-filter-severity', 'Memerlukan Penanganan Segera')
                ->click('@dc-filter-submit')
                ->waitUntilMissing("@dc-row-{$dcDefer->id}")
                ->assertPresent("@dc-row-{$dcUrgent->id}");

            // Isolasi RBAC: akses URL create ditolak
            $browser->visit(route('location-and-category.facility-categories.create'))
                ->assertDontSee('Tambah Kategori Fasilitas Baru');
            $browser->visit(route('location-and-category.damage-categories.create'))
                ->assertDontSee('Tambah Kategori Kerusakan Baru');
        });

        // 3. Isolasi RBAC Pelapor (FacilityUser): ditolak pada halaman manajemen master kategori
        $this->browse(function (Browser $browser) use ($reporter) {
            $browser->loginAs($reporter)
                ->visit(route('location-and-category.facility-categories.index'))
                ->assertDontSee('Master Kategori Fasilitas');

            $browser->visit(route('location-and-category.damage-categories.index'))
                ->assertDontSee('Master Kategori Kerusakan');
        });
    }

    /**
     * UAT-LCT-02-03: Kategori baru langsung muncul sebagai pilihan di form tambah fasilitas (Admin)
     * dan form buat laporan (Pelapor).
     */
    public function test_new_categories_appear_in_facility_and_report_creation_dropdowns(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();

        $this->browse(function (Browser $browser) use ($admin, $reporter) {
            // Admin membuat kategori fasilitas & kategori kerusakan baru
            $browser->loginAs($admin)
                ->visit(route('location-and-category.facility-categories.create'))
                ->waitFor('@fc-form')
                ->type('@fc-code', 'FC-INTG-01')
                ->type('@fc-name', 'Sistem Proteksi Kebakaran')
                ->click('@fc-submit')
                ->waitForLocation(route('location-and-category.facility-categories.index'));

            $browser->visit(route('location-and-category.damage-categories.create'))
                ->waitFor('@dc-form')
                ->type('@dc-code', 'DC-INTG-01')
                ->type('@dc-name', 'Alarm Kebakaran Mati')
                ->click('@dc-severity-urgent')
                ->click('@dc-submit')
                ->waitForLocation(route('location-and-category.damage-categories.index'));

            // Verifikasi kategori fasilitas muncul di form tambah fasilitas (Admin)
            $browser->visit(route('facility.facilities.create'))
                ->waitFor('@facility-category')
                ->assertSeeIn('@facility-category', 'Sistem Proteksi Kebakaran');

            // Verifikasi kategori kerusakan muncul di form buat laporan (Pelapor)
            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.create'))
                ->waitFor('#damage_category_id')
                ->assertSeeIn('#damage_category_id', 'Alarm Kebakaran Mati');
        });
    }

    /**
     * UAT-LCT-02-04 (FR-LCT-06): Proteksi Soft Delete ketika kategori tertaut fasilitas/laporan:
     * hanya ter-soft-delete + nonaktif, histori fasilitas/laporan utuh, dan hilang dari dropdown baru.
     */
    public function test_fr_lct_06_soft_delete_protection_preserves_history_and_hides_from_new_dropdowns(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();

        $location = Location::factory()->create(['is_active' => true]);
        $building = Building::factory()->create(['location_id' => $location->id, 'is_active' => true]);

        $usedFc = FacilityCategory::factory()->create([
            'code' => 'FC-USED-01',
            'name' => 'Kategori Fasilitas Terpakai',
            'is_active' => true,
        ]);

        $facility = Facility::factory()->create([
            'location_id' => $location->id,
            'building_id' => $building->id,
            'facility_category_id' => $usedFc->id,
            'is_active' => true,
        ]);

        $usedDc = DamageCategory::factory()->create([
            'code' => 'DC-USED-01',
            'name' => 'Kategori Kerusakan Terpakai',
            'is_active' => true,
        ]);

        $report = Report::factory()->create([
            'reporter_id' => $reporter->id,
            'location_id' => $location->id,
            'building_id' => $building->id,
            'facility_id' => $facility->id,
            'damage_category_id' => $usedDc->id,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $reporter, $usedFc, $usedDc) {
            // 1. Hapus kategori fasilitas yang tertaut ke fasilitas
            $browser->loginAs($admin)
                ->visit(route('location-and-category.facility-categories.index', ['search' => $usedFc->code]))
                ->waitFor("@fc-delete-{$usedFc->id}")
                ->click("@fc-delete-{$usedFc->id}")
                ->acceptDialog()
                ->waitForLocation(route('location-and-category.facility-categories.index'))
                ->assertSeeIn('@fc-flash-success', 'Kategori fasilitas dinonaktifkan via Soft Delete karena terhubung dengan data fasilitas.')
                ->assertMissing("@fc-row-{$usedFc->id}");

            // 2. Hapus kategori kerusakan yang tertaut ke laporan
            $browser->visit(route('location-and-category.damage-categories.index', ['search' => $usedDc->code]))
                ->waitFor("@dc-delete-{$usedDc->id}")
                ->click("@dc-delete-{$usedDc->id}")
                ->acceptDialog()
                ->waitForLocation(route('location-and-category.damage-categories.index'))
                ->assertSeeIn('@dc-flash-success', 'Kategori kerusakan dinonaktifkan via Soft Delete karena terhubung dengan data laporan.')
                ->assertMissing("@dc-row-{$usedDc->id}");

            // 3. Pastikan kedua kategori yang ter-soft-delete tidak muncul di dropdown pembuatan baru
            $browser->visit(route('facility.facilities.create'))
                ->waitFor('@facility-category')
                ->assertDontSeeIn('@facility-category', 'Kategori Fasilitas Terpakai');

            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.create'))
                ->waitFor('#damage_category_id')
                ->assertDontSeeIn('#damage_category_id', 'Kategori Kerusakan Terpakai');
        });

        // 4. Verifikasi FR-LCT-06 di Database: soft deleted, is_active = 0, histori fasilitas & laporan tetap utuh
        $this->assertSoftDeleted('facility_categories', ['id' => $usedFc->id]);
        $this->assertDatabaseHas('facility_categories', [
            'id' => $usedFc->id,
            'is_active' => 0,
        ]);
        $this->assertDatabaseHas('facilities', [
            'id' => $facility->id,
            'facility_category_id' => $usedFc->id,
        ]);

        $this->assertSoftDeleted('damage_categories', ['id' => $usedDc->id]);
        $this->assertDatabaseHas('damage_categories', [
            'id' => $usedDc->id,
            'is_active' => 0,
        ]);
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'damage_category_id' => $usedDc->id,
        ]);
    }
}
