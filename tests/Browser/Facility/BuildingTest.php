<?php

namespace Tests\Browser\Facility;

use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Location;
use App\Models\Report;
use App\Models\User;
use Database\Factories\ReportFactory;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class BuildingTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * UAT-FAC-01-01: Admin dapat menambah dan mengubah data gedung tertaut lokasi kawasan.
     */
    public function test_admin_can_create_and_update_building(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $location = Location::factory()->create(['name' => 'Kampus Bojongsoang']);

        $this->browse(function (Browser $browser) use ($admin, $location) {
            // 1. Tambah Gedung (Happy Path)
            $browser->loginAs($admin)
                ->visit(route('facility.buildings.create'))
                ->waitFor('@building-form')
                ->select('@building-location', (string) $location->id)
                ->type('@building-code', 'BLD-TULT01')
                ->type('@building-name', 'Gedung Telkom University Landmark Tower')
                ->type('@building-total-floors', '19')
                ->type('@building-description', 'Gedung perkuliahan dan laboratorium utama')
                ->click('@building-submit')
                ->waitForLocation(route('facility.buildings.index'))
                ->assertSeeIn('@building-flash-success', 'Gedung berhasil ditambahkan.')
                ->assertSee('BLD-TULT01')
                ->assertSee('Gedung Telkom University Landmark Tower')
                ->assertSee('Kampus Bojongsoang');
        });

        $this->assertDatabaseHas('buildings', [
            'location_id' => $location->id,
            'code' => 'BLD-TULT01',
            'name' => 'Gedung Telkom University Landmark Tower',
            'total_floors' => 19,
            'is_active' => 1,
        ]);

        $building = Building::where('code', 'BLD-TULT01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $building) {
            $browser->loginAs($admin)
                ->visit(route('facility.buildings.show', $building))
                ->waitFor('@building-show-name')
                ->assertSeeIn('@building-show-code', 'BLD-TULT01')
                ->assertSeeIn('@building-show-name', 'Gedung Telkom University Landmark Tower');

            // 2. Ubah Gedung (Happy Path)
            $browser->loginAs($admin)
                ->visit(route('facility.buildings.index'))
                ->waitFor("@building-edit-{$building->id}")
                ->click("@building-edit-{$building->id}")
                ->waitForLocation(route('facility.buildings.edit', $building))
                ->waitFor('@building-form')
                ->clear('@building-name')
                ->type('@building-name', 'Gedung TULT Fakultas Rekayasa Industri')
                ->clear('@building-total-floors')
                ->type('@building-total-floors', '20')
                ->click('@building-submit')
                ->waitForLocation(route('facility.buildings.index'))
                ->assertSeeIn('@building-flash-success', 'Gedung berhasil diperbarui.')
                ->assertSee('Gedung TULT Fakultas Rekayasa Industri');
        });

        $this->assertDatabaseHas('buildings', [
            'id' => $building->id,
            'code' => 'BLD-TULT01',
            'name' => 'Gedung TULT Fakultas Rekayasa Industri',
            'total_floors' => 20,
        ]);
    }

    /**
     * UAT-FAC-01-02: Validasi menolak field wajib kosong, jumlah lantai invalid (< 1), dan kode gedung duplikat.
     */
    public function test_admin_validation_rejects_empty_invalid_floors_and_duplicate_code(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $location = Location::factory()->create();
        Building::factory()->create([
            'location_id' => $location->id,
            'code' => 'BLD-DUP01',
            'name' => 'Gedung Existing',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $location) {
            // 1. Uji field wajib kosong (nonaktifkan validasi HTML5 browser pada form gedung)
            $browser->loginAs($admin)
                ->visit(route('facility.buildings.create'))
                ->waitFor('@building-form')
                ->script("document.querySelector('[dusk=\"building-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->clear('@building-code')
                ->clear('@building-name')
                ->clear('@building-total-floors')
                ->click('@building-submit')
                ->waitFor('@building-error-location_id')
                ->assertPresent('@building-error-code')
                ->assertPresent('@building-error-name')
                ->assertPresent('@building-error-total_floors');

            // 2. Uji kode gedung duplikat & total lantai invalid (0)
            $browser->script("document.querySelector('[dusk=\"building-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->select('@building-location', (string) $location->id)
                ->type('@building-code', 'BLD-DUP01')
                ->type('@building-name', 'Gedung Duplikat Gagal')
                ->clear('@building-total-floors')
                ->type('@building-total-floors', '0')
                ->click('@building-submit')
                ->waitFor('@building-error-code')
                ->assertPresent('@building-error-total_floors');
        });

        $this->assertDatabaseMissing('buildings', [
            'name' => 'Gedung Duplikat Gagal',
        ]);
    }

    /**
     * UAT-FAC-01-03: Soft-delete/nonaktifkan gedung berhistori: hilang dari form laporan baru, histori lama tetap utuh di DB.
     */
    public function test_soft_deleted_building_disappears_from_new_report_form_while_history_remains(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();
        $location = Location::factory()->create(['name' => 'Kawasan Timur']);

        $activeBuilding = Building::factory()->create([
            'location_id' => $location->id,
            'code' => 'BLD-AKTIF',
            'name' => 'Gedung Aktif Tersedia',
            'is_active' => true,
        ]);

        $historicalBuilding = Building::factory()->create([
            'location_id' => $location->id,
            'code' => 'BLD-HIST',
            'name' => 'Gedung Lama Berhistori',
            'is_active' => true,
        ]);

        $emptyBuilding = Building::factory()->create([
            'location_id' => $location->id,
            'code' => 'BLD-KOSONG',
            'name' => 'Gedung Kosong Dihapus',
            'is_active' => true,
        ]);

        // Buat histori laporan lama jika ReportFactory tersedia di codebase
        $historicalReportId = null;
        if (class_exists(ReportFactory::class)) {
            $report = Report::factory()->create([
                'building_id' => $historicalBuilding->id,
            ]);
            $historicalReportId = $report->id;
        }

        $this->browse(function (Browser $browser) use ($admin, $historicalBuilding, $emptyBuilding) {
            // 1. Hapus gedung tanpa relasi -> ter-soft-delete & hilang dari tabel
            $browser->loginAs($admin)
                ->visit(route('facility.buildings.index', ['search' => $emptyBuilding->code]))
                ->waitFor("@building-delete-{$emptyBuilding->id}")
                ->click("@building-delete-{$emptyBuilding->id}")
                ->acceptDialog()
                ->waitForLocation(route('facility.buildings.index'))
                ->assertSeeIn('@building-flash-success', 'Gedung berhasil dihapus atau dinonaktifkan.')
                ->assertMissing("@building-row-{$emptyBuilding->id}")
                ->assertDontSee('Gedung Kosong Dihapus');

            // 2. Hapus gedung berhistori -> otomatis dinonaktifkan (is_active = false) agar integritas histori terjaga
            $browser->visit(route('facility.buildings.index', ['search' => $historicalBuilding->code]))
                ->waitFor("@building-delete-{$historicalBuilding->id}")
                ->click("@building-delete-{$historicalBuilding->id}")
                ->acceptDialog()
                ->waitForLocation(route('facility.buildings.index'))
                ->assertSeeIn('@building-flash-success', 'Gedung berhasil dihapus atau dinonaktifkan.');
        });

        $this->assertSoftDeleted('buildings', [
            'id' => $emptyBuilding->id,
        ]);

        if ($historicalReportId !== null) {
            $this->assertDatabaseHas('buildings', [
                'id' => $historicalBuilding->id,
                'is_active' => 0,
            ]);
            $this->assertDatabaseHas('reports', [
                'id' => $historicalReportId,
                'building_id' => $historicalBuilding->id,
            ]);
        } else {
            $this->assertSoftDeleted('buildings', [
                'id' => $historicalBuilding->id,
            ]);
        }

        // 3. Pelapor membuka form laporan baru & endpoint dropdown gedung: gedung aktif muncul, gedung nonaktif/terhapus tidak muncul
        $this->browse(function (Browser $browser) use ($reporter, $activeBuilding, $historicalBuilding, $emptyBuilding) {
            $browser->loginAs($reporter)
                ->visit(route('reporting.reports.create'))
                ->pause(500)
                ->assertDontSee($historicalBuilding->name)
                ->assertDontSee($emptyBuilding->name);

            $browser->visit(route('reporting.public.buildings', ['location_id' => $activeBuilding->location_id]))
                ->assertSee($activeBuilding->name)
                ->assertDontSee($historicalBuilding->name)
                ->assertDontSee($emptyBuilding->name);
        });
    }

    /**
     * UAT-FAC-01-04 & UAT-FAC-01-05 (Regression Fix):
     * Pelapor (facility_user) memiliki akses baca (read-only), bisa mencari & menyaring gedung,
     * tidak melihat tombol CRUD, dan ditolak jika mengakses URL create/edit langsung.
     */
    public function test_reporter_has_read_only_access_can_search_filter_and_is_blocked_from_crud(): void
    {
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();
        $loc1 = Location::factory()->create(['name' => 'Kawasan Utara']);
        $loc2 = Location::factory()->create(['name' => 'Kawasan Selatan']);

        $building1 = Building::factory()->create([
            'location_id' => $loc1->id,
            'code' => 'BLD-UTR01',
            'name' => 'Gedung Rektorat Utara',
            'is_active' => true,
        ]);

        $building2 = Building::factory()->create([
            'location_id' => $loc2->id,
            'code' => 'BLD-SLT02',
            'name' => 'Gedung Workshop Selatan',
            'is_active' => false,
        ]);

        $this->browse(function (Browser $browser) use ($reporter, $loc2, $building1, $building2) {
            // 1. Buka daftar gedung sebagai Pelapor & pastikan tombol CRUD tidak muncul
            $browser->loginAs($reporter)
                ->visit(route('facility.buildings.index'))
                ->waitFor('@building-filter-search')
                ->assertSee('BLD-UTR01')
                ->assertSee('Gedung Rektorat Utara')
                ->assertSee('BLD-SLT02')
                ->assertSee('Gedung Workshop Selatan')
                ->assertDontSee('Tambah Gedung')
                ->assertMissing("@building-edit-{$building1->id}")
                ->assertMissing("@building-delete-{$building1->id}");

            // 2. Uji pencarian berdasarkan nama/kode gedung
            $browser->type('@building-filter-search', 'Rektorat Utara')
                ->click('@building-filter-submit')
                ->waitFor("@building-row-{$building1->id}")
                ->assertSee('Gedung Rektorat Utara')
                ->assertDontSee('Gedung Workshop Selatan');

            // 3. Reset & uji filter kombinasi lokasi kawasan + status Nonaktif
            $browser->visit(route('facility.buildings.index'))
                ->waitFor('@building-filter-location')
                ->select('@building-filter-location', (string) $loc2->id)
                ->select('@building-filter-status', '0')
                ->click('@building-filter-submit')
                ->waitFor("@building-row-{$building2->id}")
                ->assertSee('Gedung Workshop Selatan')
                ->assertDontSee('Gedung Rektorat Utara');

            // 4. Uji isolasi RBAC: akses langsung URL create & edit harus ditolak (tidak bisa membuka form)
            $browser->visit(route('facility.buildings.create'))
                ->assertDontSee('Tambah Gedung Baru')
                ->assertDontSee('Simpan Gedung');

            $browser->visit(route('facility.buildings.edit', $building1))
                ->assertDontSee('Perbarui Informasi Gedung')
                ->assertDontSee('Perbarui Gedung');
        });
    }
}
