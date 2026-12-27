<?php

namespace Tests\Browser\LocationAndCategory;

use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Location;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LocationTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * UAT-LCT-01-01: Admin membuat lokasi induk lalu sub-kawasan (parent_id),
     * kemudian mengubah nama, kode, deskripsi, dan hierarki.
     */
    public function test_admin_can_create_root_and_child_location_then_update_details_and_hierarchy(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $secondParent = Location::factory()->create([
            'code' => 'LOC-INDUK02',
            'name' => 'Kampus Cabang Jakarta',
            'region' => 'Jakarta',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            // 1. Admin membuat lokasi induk (root)
            $browser->loginAs($admin)
                ->visit(route('location-and-category.locations.create'))
                ->waitFor('@location-form')
                ->type('@location-code', 'LOC-INDUK01')
                ->type('@location-name', 'Kampus Utama Bojongsoang')
                ->type('@location-region', 'Bandung')
                ->type('@location-address', 'Jl. Telekomunikasi No. 1, Terusan Buah Batu')
                ->type('@location-description', 'Kawasan kampus induk utama')
                ->click('@location-submit')
                ->waitForLocation(route('location-and-category.locations.index'))
                ->assertSeeIn('@location-flash-success', 'Lokasi berhasil ditambahkan.')
                ->assertSee('LOC-INDUK01')
                ->assertSee('Kampus Utama Bojongsoang')
                ->assertSee('Induk Utama');
        });

        $this->assertDatabaseHas('locations', [
            'code' => 'LOC-INDUK01',
            'name' => 'Kampus Utama Bojongsoang',
            'region' => 'Bandung',
            'parent_id' => null,
            'is_active' => 1,
        ]);

        $parentLocation = Location::where('code', 'LOC-INDUK01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $parentLocation) {
            // 2. Admin membuat sub-kawasan dengan parent_id mengarah ke lokasi induk
            $browser->loginAs($admin)
                ->visit(route('location-and-category.locations.index'))
                ->waitFor('@location-create-btn')
                ->click('@location-create-btn')
                ->waitForLocation(route('location-and-category.locations.create'))
                ->waitFor('@location-form')
                ->select('@location-parent', (string) $parentLocation->id)
                ->type('@location-code', 'LOC-SUB01')
                ->type('@location-name', 'Zona Asrama Putra')
                ->type('@location-region', 'Bandung')
                ->type('@location-address', 'Komplek Asrama Putra Telkom University')
                ->type('@location-description', 'Sub-kawasan hunian mahasiswa')
                ->click('@location-submit')
                ->waitForLocation(route('location-and-category.locations.index'))
                ->assertSeeIn('@location-flash-success', 'Lokasi berhasil ditambahkan.')
                ->assertSee('LOC-SUB01')
                ->assertSee('Zona Asrama Putra')
                ->assertSee($parentLocation->name);
        });

        $this->assertDatabaseHas('locations', [
            'code' => 'LOC-SUB01',
            'name' => 'Zona Asrama Putra',
            'parent_id' => $parentLocation->id,
            'is_active' => 1,
        ]);

        $childLocation = Location::where('code', 'LOC-SUB01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $childLocation, $secondParent) {
            // Verifikasi halaman detail lokasi induk menampilkan sub-kawasan
            $browser->loginAs($admin)
                ->visit(route('location-and-category.locations.show', $childLocation->parent))
                ->waitFor('@location-show-name')
                ->assertSeeIn('@location-show-code', 'LOC-INDUK01')
                ->assertSee('Zona Asrama Putra');

            // 3. Admin mengubah nama, kode, deskripsi, dan hierarki (parent_id) sub-kawasan
            $browser->loginAs($admin)
                ->visit(route('location-and-category.locations.index'))
                ->waitFor("@location-edit-{$childLocation->id}")
                ->click("@location-edit-{$childLocation->id}")
                ->waitForLocation(route('location-and-category.locations.edit', $childLocation))
                ->waitFor('@location-form')
                ->select('@location-parent', (string) $secondParent->id)
                ->clear('@location-code')
                ->type('@location-code', 'LOC-SUB01-REV')
                ->clear('@location-name')
                ->type('@location-name', 'Zona Asrama Terpadu Jakarta')
                ->clear('@location-description')
                ->type('@location-description', 'Deskripsi dan hierarki kawasan telah diperbarui')
                ->click('@location-submit')
                ->waitForLocation(route('location-and-category.locations.index'))
                ->assertSeeIn('@location-flash-success', 'Lokasi berhasil diperbarui.')
                ->assertSee('LOC-SUB01-REV')
                ->assertSee('Zona Asrama Terpadu Jakarta')
                ->assertSee($secondParent->name);
        });

        $this->assertDatabaseHas('locations', [
            'id' => $childLocation->id,
            'parent_id' => $secondParent->id,
            'code' => 'LOC-SUB01-REV',
            'name' => 'Zona Asrama Terpadu Jakarta',
            'description' => 'Deskripsi dan hierarki kawasan telah diperbarui',
        ]);
    }

    /**
     * UAT-LCT-01-02: Validasi menolak field wajib kosong dan kode kawasan duplikat.
     */
    public function test_admin_validation_rejects_empty_required_fields_and_duplicate_code(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $existing = Location::factory()->create([
            'code' => 'LOC-DUP01',
            'name' => 'Kawasan Existing',
        ]);
        $other = Location::factory()->create([
            'code' => 'LOC-OTHER01',
            'name' => 'Kawasan Lain',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $existing, $other) {
            // 1. Uji field wajib kosong pada form tambah (nonaktifkan validasi HTML5 browser)
            $browser->loginAs($admin)
                ->visit(route('location-and-category.locations.create'))
                ->waitFor('@location-form')
                ->script("document.querySelector('[dusk=\"location-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->clear('@location-code')
                ->clear('@location-name')
                ->clear('@location-region')
                ->clear('@location-address')
                ->click('@location-submit')
                ->waitFor('@location-error-code')
                ->assertPresent('@location-error-name')
                ->assertPresent('@location-error-region')
                ->assertPresent('@location-error-address');

            // 2. Uji kode kawasan duplikat pada form tambah
            $browser->script("document.querySelector('[dusk=\"location-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->type('@location-code', $existing->code)
                ->type('@location-name', 'Lokasi Duplikat Gagal')
                ->type('@location-region', 'Bandung')
                ->type('@location-address', 'Jl. Percobaan No. 99')
                ->click('@location-submit')
                ->waitFor('@location-error-code');

            // 3. Uji kode kawasan duplikat pada form ubah
            $browser->visit(route('location-and-category.locations.edit', $other))
                ->waitFor('@location-form')
                ->script("document.querySelector('[dusk=\"location-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->clear('@location-code')
                ->type('@location-code', $existing->code)
                ->click('@location-submit')
                ->waitFor('@location-error-code');
        });

        $this->assertDatabaseMissing('locations', [
            'name' => 'Lokasi Duplikat Gagal',
        ]);
        $this->assertDatabaseHas('locations', [
            'id' => $other->id,
            'code' => 'LOC-OTHER01',
        ]);
    }

    /**
     * UAT-LCT-01-03: Uji soft-delete lokasi tanpa relasi dan penonaktifan aman lokasi
     * yang sudah memiliki gedung/laporan (histori gedung/laporan tetap utuh).
     */
    public function test_soft_delete_and_safe_deactivation_preserves_building_and_report_history(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();

        $unusedLocation = Location::factory()->create([
            'code' => 'LOC-UNUSED01',
            'name' => 'Kawasan Kosong Dihapus',
            'is_active' => true,
        ]);

        $historicalLocation = Location::factory()->create([
            'code' => 'LOC-HIST01',
            'name' => 'Kawasan Berhistori Gedung',
            'is_active' => true,
        ]);

        $building = Building::factory()->create([
            'location_id' => $historicalLocation->id,
            'code' => 'BLD-HIST01',
            'name' => 'Gedung Histori Lokasi',
            'is_active' => true,
        ]);

        $report = Report::factory()->create([
            'location_id' => $historicalLocation->id,
            'building_id' => $building->id,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $unusedLocation, $historicalLocation) {
            // 1. Hapus lokasi tanpa relasi -> ter-soft-delete & hilang dari tabel
            $browser->loginAs($admin)
                ->visit(route('location-and-category.locations.index', ['search' => $unusedLocation->code]))
                ->waitFor("@location-delete-{$unusedLocation->id}")
                ->click("@location-delete-{$unusedLocation->id}")
                ->acceptDialog()
                ->waitForLocation(route('location-and-category.locations.index'))
                ->assertSeeIn('@location-flash-success', 'Lokasi berhasil dihapus.')
                ->assertMissing("@location-row-{$unusedLocation->id}")
                ->assertDontSee('Kawasan Kosong Dihapus');

            // 2. Hapus lokasi berhistori gedung/laporan -> dinonaktifkan aman (is_active = false)
            $browser->visit(route('location-and-category.locations.index', ['search' => $historicalLocation->code]))
                ->waitFor("@location-delete-{$historicalLocation->id}")
                ->click("@location-delete-{$historicalLocation->id}")
                ->acceptDialog()
                ->waitForLocation(route('location-and-category.locations.index'))
                ->assertSeeIn('@location-flash-success', 'Lokasi dinonaktifkan karena memiliki sub-lokasi, gedung, atau fasilitas terkait.')
                ->assertSeeIn("@location-row-{$historicalLocation->id}", 'Nonaktif');
        });

        $this->assertSoftDeleted('locations', [
            'id' => $unusedLocation->id,
        ]);

        $this->assertDatabaseHas('locations', [
            'id' => $historicalLocation->id,
            'is_active' => 0,
            'deleted_at' => null,
        ]);

        $this->assertDatabaseHas('buildings', [
            'id' => $building->id,
            'location_id' => $historicalLocation->id,
        ]);

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'location_id' => $historicalLocation->id,
            'building_id' => $building->id,
        ]);
    }

    /**
     * UAT-LCT-01-04 & 05: Uji pencarian nama & filter berdasarkan region/status/hierarki
     * dengan akses read-only (Supervisor) serta isolasi RBAC Pelapor (FacilityUser).
     */
    public function test_read_only_user_can_search_and_filter_locations_while_reporter_is_isolated(): void
    {
        $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();

        $rootBandung = Location::factory()->create([
            'parent_id' => null,
            'code' => 'LOC-BDG-ROOT',
            'name' => 'Kawasan Induk Bandung',
            'region' => 'Bandung',
            'is_active' => true,
        ]);

        $childBandung = Location::factory()->withParent($rootBandung)->create([
            'code' => 'LOC-BDG-SUB',
            'name' => 'Sub Kawasan Timur Bandung',
            'region' => 'Bandung',
            'is_active' => true,
        ]);

        $inactiveJakarta = Location::factory()->inactive()->create([
            'parent_id' => null,
            'code' => 'LOC-JKT-OFF',
            'name' => 'Kawasan Nonaktif Jakarta',
            'region' => 'Jakarta',
        ]);

        $this->browse(function (Browser $browser) use ($supervisor, $rootBandung, $childBandung, $inactiveJakarta) {
            // 1. Login sebagai role read-only (Supervisor) & pastikan tombol CRUD tidak muncul
            $browser->loginAs($supervisor)
                ->visit(route('location-and-category.locations.index'))
                ->waitFor('@location-filter-search')
                ->assertSee('LOC-BDG-ROOT')
                ->assertSee('LOC-BDG-SUB')
                ->assertSee('LOC-JKT-OFF')
                ->assertMissing('@location-create-btn')
                ->assertMissing("@location-edit-{$rootBandung->id}")
                ->assertMissing("@location-delete-{$rootBandung->id}");

            // 2. Uji pencarian nama lokasi
            $browser->type('@location-filter-search', 'Timur Bandung')
                ->click('@location-filter-submit')
                ->waitUntilMissing("@location-row-{$inactiveJakarta->id}")
                ->assertMissing("@location-row-{$rootBandung->id}")
                ->assertPresent("@location-row-{$childBandung->id}")
                ->assertSeeIn("@location-row-{$childBandung->id}", 'Sub Kawasan Timur Bandung');

            // 3. Reset & uji filter region + status Nonaktif
            $browser->click('@location-filter-reset')
                ->waitFor('@location-filter-region')
                ->select('@location-filter-region', 'Jakarta')
                ->select('@location-filter-status', '0')
                ->click('@location-filter-submit')
                ->waitUntilMissing("@location-row-{$rootBandung->id}")
                ->assertMissing("@location-row-{$childBandung->id}")
                ->assertPresent("@location-row-{$inactiveJakarta->id}")
                ->assertSeeIn("@location-row-{$inactiveJakarta->id}", 'Kawasan Nonaktif Jakarta');

            // 4. Reset & uji filter hierarki (sub-lokasi dari rootBandung)
            $browser->click('@location-filter-reset')
                ->waitFor('@location-filter-parent')
                ->select('@location-filter-parent', (string) $rootBandung->id)
                ->click('@location-filter-submit')
                ->waitUntilMissing("@location-row-{$inactiveJakarta->id}")
                ->assertMissing("@location-row-{$rootBandung->id}")
                ->assertPresent("@location-row-{$childBandung->id}")
                ->assertSeeIn("@location-row-{$childBandung->id}", 'Sub Kawasan Timur Bandung');

            // 5. Uji filter hierarki Root (Lokasi Induk Utama)
            $browser->click('@location-filter-reset')
                ->waitFor('@location-filter-parent')
                ->select('@location-filter-parent', 'root')
                ->click('@location-filter-submit')
                ->waitUntilMissing("@location-row-{$childBandung->id}")
                ->assertPresent("@location-row-{$rootBandung->id}")
                ->assertSeeIn("@location-row-{$rootBandung->id}", 'Kawasan Induk Bandung');

            // 6. Uji isolasi RBAC: akses langsung URL create & edit harus ditolak untuk role read-only
            $browser->visit(route('location-and-category.locations.create'))
                ->assertDontSee('Tambah Lokasi Baru')
                ->assertDontSee('Simpan Lokasi');

            $browser->visit(route('location-and-category.locations.edit', $rootBandung))
                ->assertDontSee('Simpan Perubahan');
        });

        // 7. Uji isolasi RBAC Pelapor (facility_user): ditolak pada modul master lokasi
        $this->browse(function (Browser $browser) use ($reporter, $rootBandung) {
            $browser->loginAs($reporter)
                ->visit(route('location-and-category.locations.index'))
                ->assertDontSee('Master Lokasi Kawasan');

            $browser->visit(route('location-and-category.locations.create'))
                ->assertDontSee('Tambah Lokasi Baru');

            $browser->visit(route('location-and-category.locations.edit', $rootBandung))
                ->assertDontSee('Simpan Perubahan');
        });
    }
}
