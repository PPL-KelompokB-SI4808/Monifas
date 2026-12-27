<?php

namespace Tests\Browser\LocationAndCategory;

use App\Enums\UserRole;
use App\Models\AreaZone;
use App\Models\Building;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AreaZoneTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * UAT-LCT-03-01: Admin membuat zona di bawah lokasi induk (blok, jam buka/tutup H:i, nama & kontak PIC);
     * uji penolakan saat operating_hours_end <= operating_hours_start, lalu simpan jam valid.
     */
    public function test_admin_validates_operating_hours_and_creates_area_zone(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $location = Location::factory()->create([
            'code' => 'LOC-MAIN-01',
            'name' => 'Kampus Utama Selatan',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $location) {
            // 1. Uji penolakan saat operating_hours_end < operating_hours_start
            $browser->loginAs($admin)
                ->visit(route('location-and-category.area-zones.create'))
                ->waitFor('@az-form')
                ->script("document.querySelector('[dusk=\"az-form\"]').setAttribute('novalidate', 'novalidate');");

            $browser->select('@az-location', (string) $location->id)
                ->type('@az-code', 'ZONE-UTARA-01')
                ->type('@az-name', 'Zona Akademik Utara')
                ->type('@az-block-coordinates', 'Blok A1 - A4')
                ->type('@az-pic-name', 'Budi Santoso')
                ->type('@az-pic-phone', '081234567890')
                ->script([
                    "document.querySelector('[dusk=\"az-hours-start\"]').value = '17:00';",
                    "document.querySelector('[dusk=\"az-hours-end\"]').value = '08:00';",
                ]);

            $browser->click('@az-submit')
                ->waitFor('@az-error-operating_hours_end')
                ->assertSeeIn('@az-error-operating_hours_end', 'Jam selesai operasional harus setelah jam mulai operasional.');

            // 2. Uji penolakan saat operating_hours_end == operating_hours_start
            $browser->script([
                "document.querySelector('[dusk=\"az-form\"]').setAttribute('novalidate', 'novalidate');",
                "document.querySelector('[dusk=\"az-hours-start\"]').value = '08:00';",
                "document.querySelector('[dusk=\"az-hours-end\"]').value = '08:00';",
            ]);

            $browser->click('@az-submit')
                ->waitFor('@az-error-operating_hours_end')
                ->assertSeeIn('@az-error-operating_hours_end', 'Jam selesai operasional harus setelah jam mulai operasional.');
        });

        $this->assertDatabaseMissing('area_zones', [
            'code' => 'ZONE-UTARA-01',
        ]);

        $this->browse(function (Browser $browser) {
            // 3. Simpan dengan jam operasional valid (07:00 - 19:00)
            $browser->script([
                "document.querySelector('[dusk=\"az-hours-start\"]').value = '07:00';",
                "document.querySelector('[dusk=\"az-hours-end\"]').value = '19:00';",
            ]);

            $browser->click('@az-submit')
                ->waitForLocation(route('location-and-category.area-zones.index'))
                ->assertSeeIn('@az-flash-success', 'Zona sub-kawasan berhasil ditambahkan.')
                ->assertSee('ZONE-UTARA-01')
                ->assertSee('Zona Akademik Utara')
                ->assertSee('Blok A1 - A4')
                ->assertSee('07:00 - 19:00')
                ->assertSee('Budi Santoso');
        });

        $this->assertDatabaseHas('area_zones', [
            'location_id' => $location->id,
            'code' => 'ZONE-UTARA-01',
            'name' => 'Zona Akademik Utara',
            'block_coordinates' => 'Blok A1 - A4',
            'pic_name' => 'Budi Santoso',
            'pic_contact_phone' => '081234567890',
            'is_active' => 1,
        ]);
    }

    /**
     * UAT-LCT-03-02: Uji filter zona per lokasi induk dan ubah batas blok/jam/PIC.
     */
    public function test_admin_can_filter_by_parent_location_and_update_zone_details(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $locationA = Location::factory()->create(['code' => 'LOC-A', 'name' => 'Kawasan A', 'is_active' => true]);
        $locationB = Location::factory()->create(['code' => 'LOC-B', 'name' => 'Kawasan B', 'is_active' => true]);

        $zoneA = AreaZone::factory()->create([
            'location_id' => $locationA->id,
            'code' => 'ZONE-A1',
            'name' => 'Zona Lab A',
            'block_coordinates' => 'Blok L1',
            'operating_hours_start' => '08:00:00',
            'operating_hours_end' => '16:00:00',
            'pic_name' => 'PIC Awal',
            'pic_contact_phone' => '081111111111',
            'is_active' => true,
        ]);

        $zoneB = AreaZone::factory()->create([
            'location_id' => $locationB->id,
            'code' => 'ZONE-B1',
            'name' => 'Zona Asrama B',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $locationA, $zoneA, $zoneB) {
            // 1. Filter zona berdasarkan lokasi induk
            $browser->loginAs($admin)
                ->visit(route('location-and-category.area-zones.index'))
                ->waitFor('@az-filter-location')
                ->select('@az-filter-location', (string) $locationA->id)
                ->click('@az-filter-submit')
                ->waitUntilMissing("@az-row-{$zoneB->id}")
                ->assertPresent("@az-row-{$zoneA->id}")
                ->assertSeeIn("@az-row-{$zoneA->id}", 'Zona Lab A');

            // 2. Ubah batas blok, jam operasional, dan data PIC
            $browser->click("@az-edit-{$zoneA->id}")
                ->waitForLocation(route('location-and-category.area-zones.edit', $zoneA))
                ->waitFor('@az-form')
                ->clear('@az-block-coordinates')
                ->type('@az-block-coordinates', 'Blok L1 - L5 Terpadu')
                ->clear('@az-pic-name')
                ->type('@az-pic-name', 'Siti Rahmawati')
                ->clear('@az-pic-phone')
                ->type('@az-pic-phone', '089876543210')
                ->script([
                    "document.querySelector('[dusk=\"az-hours-start\"]').value = '06:30';",
                    "document.querySelector('[dusk=\"az-hours-end\"]').value = '21:00';",
                ]);

            $browser->click('@az-submit')
                ->waitForLocation(route('location-and-category.area-zones.index'))
                ->assertSeeIn('@az-flash-success', 'Zona sub-kawasan berhasil diperbarui.')
                ->assertSeeIn("@az-row-{$zoneA->id}", 'Blok L1 - L5 Terpadu')
                ->assertSeeIn("@az-row-{$zoneA->id}", '06:30 - 21:00')
                ->assertSeeIn("@az-row-{$zoneA->id}", 'Siti Rahmawati');
        });

        $this->assertDatabaseHas('area_zones', [
            'id' => $zoneA->id,
            'block_coordinates' => 'Blok L1 - L5 Terpadu',
            'pic_name' => 'Siti Rahmawati',
            'pic_contact_phone' => '089876543210',
        ]);
    }

    /**
     * UAT-LCT-03-03: Admin menonaktifkan/menghapus zona yang terhubung ke wilayah kerja petugas
     * (maintenance_officer_zones) dan gedung; memastikan soft delete tidak merusak data petugas/gedung.
     */
    public function test_soft_delete_and_safe_deactivation_preserves_officer_zones_and_buildings(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $location = Location::factory()->create(['is_active' => true]);

        $zoneWithOfficer = AreaZone::factory()->create([
            'location_id' => $location->id,
            'code' => 'ZONE-OFF-01',
            'name' => 'Zona Patroli Petugas',
            'is_active' => true,
        ]);

        $officer = MaintenanceOfficer::factory()->create();
        DB::table('maintenance_officer_zones')->insert([
            'maintenance_officer_id' => $officer->id,
            'location_id' => $location->id,
            'area_zone_id' => $zoneWithOfficer->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $zoneWithBuilding = AreaZone::factory()->create([
            'location_id' => $location->id,
            'code' => 'ZONE-BLD-01',
            'name' => 'Zona Berisi Gedung',
            'is_active' => true,
        ]);

        $building = Building::factory()->create([
            'location_id' => $location->id,
            'area_zone_id' => $zoneWithBuilding->id,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $zoneWithOfficer, $zoneWithBuilding) {
            // 1. Hapus zona yang terhubung ke maintenance_officer_zones -> soft delete aman, relasi petugas tetap utuh
            $browser->loginAs($admin)
                ->visit(route('location-and-category.area-zones.index', ['search' => $zoneWithOfficer->code]))
                ->waitFor("@az-delete-{$zoneWithOfficer->id}")
                ->click("@az-delete-{$zoneWithOfficer->id}")
                ->acceptDialog()
                ->waitForLocation(route('location-and-category.area-zones.index'))
                ->assertSeeIn('@az-flash-success', 'Zona sub-kawasan berhasil dihapus.')
                ->assertMissing("@az-row-{$zoneWithOfficer->id}");

            // 2. Hapus zona yang terhubung ke gedung -> otomatis dinonaktifkan aman (is_active = false)
            $browser->visit(route('location-and-category.area-zones.index', ['search' => $zoneWithBuilding->code]))
                ->waitFor("@az-delete-{$zoneWithBuilding->id}")
                ->click("@az-delete-{$zoneWithBuilding->id}")
                ->acceptDialog()
                ->waitForLocation(route('location-and-category.area-zones.index'))
                ->assertSeeIn('@az-flash-success', 'Zona dinonaktifkan karena masih memiliki gedung terkait.')
                ->assertSeeIn("@az-row-{$zoneWithBuilding->id}", 'Nonaktif');
        });

        $this->assertSoftDeleted('area_zones', [
            'id' => $zoneWithOfficer->id,
        ]);
        $this->assertDatabaseHas('maintenance_officers', [
            'id' => $officer->id,
        ]);
        $this->assertDatabaseHas('maintenance_officer_zones', [
            'maintenance_officer_id' => $officer->id,
            'location_id' => $location->id,
            'area_zone_id' => $zoneWithOfficer->id,
        ]);

        $this->assertDatabaseHas('area_zones', [
            'id' => $zoneWithBuilding->id,
            'is_active' => 0,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('buildings', [
            'id' => $building->id,
            'area_zone_id' => $zoneWithBuilding->id,
        ]);
    }

    /**
     * UAT-LCT-03-04 & 05: Uji pemisahan akses cakupan operasional Supervisor (read-only)
     * serta isolasi RBAC Pelapor (FacilityUser).
     */
    public function test_supervisor_has_read_only_access_and_reporter_is_isolated(): void
    {
        $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();

        $loc1 = Location::factory()->create(['name' => 'Kawasan Timur', 'is_active' => true]);
        $loc2 = Location::factory()->create(['name' => 'Kawasan Barat', 'is_active' => true]);

        $zone1 = AreaZone::factory()->create([
            'location_id' => $loc1->id,
            'code' => 'ZONE-TMR-01',
            'name' => 'Zona Timur Operasional',
            'is_active' => true,
        ]);

        $zone2 = AreaZone::factory()->inactive()->create([
            'location_id' => $loc2->id,
            'code' => 'ZONE-BRT-02',
            'name' => 'Zona Barat Nonaktif',
        ]);

        $this->browse(function (Browser $browser) use ($supervisor, $reporter, $loc1, $zone1, $zone2) {
            // 1. Supervisor melihat daftar zona (read-only) & menyaring berdasarkan lokasi
            $browser->loginAs($supervisor)
                ->visit(route('location-and-category.area-zones.index'))
                ->waitFor('@az-filter-location')
                ->assertMissing('@az-create-btn')
                ->assertMissing("@az-edit-{$zone1->id}")
                ->assertMissing("@az-delete-{$zone1->id}")
                ->select('@az-filter-location', (string) $loc1->id)
                ->click('@az-filter-submit')
                ->waitUntilMissing("@az-row-{$zone2->id}")
                ->assertPresent("@az-row-{$zone1->id}");

            // 2. Isolasi RBAC Supervisor: akses langsung URL create & edit ditolak
            $browser->visit(route('location-and-category.area-zones.create'))
                ->assertDontSee('Simpan Zona');

            $browser->visit(route('location-and-category.area-zones.edit', $zone1))
                ->assertDontSee('Simpan Perubahan');

            // 3. Isolasi RBAC Pelapor (FacilityUser): akses halaman area-zones ditolak
            $browser->loginAs($reporter)
                ->visit(route('location-and-category.area-zones.index'))
                ->assertDontSee('Zona Sub-Kawasan');

            $browser->visit(route('location-and-category.area-zones.create'))
                ->assertDontSee('Simpan Zona');
        });
    }
}
