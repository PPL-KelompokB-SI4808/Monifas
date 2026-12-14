<?php

namespace Tests\Browser\Facility;

use App\Enums\FacilityCondition;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class FacilityTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * UAT-FAC-03-01: Admin dapat menambah dan mengubah data fasilitas menggunakan cascading dropdown Lokasi -> Gedung -> Ruangan.
     */
    public function test_admin_can_create_and_update_facility_with_cascading_dropdowns(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $location = Location::factory()->create(['name' => 'Kampus Bojongsoang']);
        $building = Building::factory()->create([
            'location_id' => $location->id,
            'name' => 'Gedung TULT',
            'is_active' => true,
        ]);
        $room = Room::factory()->create([
            'building_id' => $building->id,
            'name' => 'Ruang Kuliah 0801',
            'is_active' => true,
        ]);
        $category = FacilityCategory::factory()->create(['name' => 'Elektronik & HVAC']);

        $secondCondition = FacilityCondition::cases()[1] ?? FacilityCondition::cases()[0];

        $this->browse(function (Browser $browser) use ($admin, $location, $building, $room, $category) {
            // 1. Tambah Fasilitas dengan urutan pilih berjenjang: Lokasi -> Gedung -> Ruangan
            $browser->loginAs($admin)
                ->visit(route('facility.facilities.create'))
                ->waitFor('select[name="location_id"]')
                ->select('location_id', (string) $location->id)
                ->waitFor("select[name='building_id'] option[value='{$building->id}']")
                ->select('building_id', (string) $building->id)
                ->waitFor("select[name='room_id'] option[value='{$room->id}']")
                ->select('room_id', (string) $room->id)
                ->type('code', 'FAC-HVAC-0801')
                ->type('name', 'AC Daikin Inverter 2 PK')
                ->select('facility_category_id', (string) $category->id)
                ->select('condition', 'good')
                ->type('specifications', 'Daya 1500W, instalasi dinding utara')
                ->press('Simpan Fasilitas')
                ->waitForLocation(route('facility.facilities.index'))
                ->assertSee('Fasilitas berhasil ditambahkan.')
                ->assertSee('FAC-HVAC-0801')
                ->assertSee('AC Daikin Inverter 2 PK')
                ->assertSee('Elektronik & HVAC')
                ->assertSee('Gedung TULT')
                ->assertSee('Ruang Kuliah 0801');
        });

        $this->assertDatabaseHas('facilities', [
            'location_id' => $location->id,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'facility_category_id' => $category->id,
            'code' => 'FAC-HVAC-0801',
            'name' => 'AC Daikin Inverter 2 PK',
            'condition' => 'good',
            'is_active' => 1,
        ]);

        $facility = Facility::where('code', 'FAC-HVAC-0801')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $facility, $secondCondition) {
            // 2. Ubah Fasilitas & pembaruan status kondisi
            $browser->loginAs($admin)
                ->visit(route('facility.facilities.index'))
                ->waitFor('a[title="Ubah"]')
                ->click('a[title="Ubah"]')
                ->waitForLocation(route('facility.facilities.edit', $facility))
                ->clear('name')
                ->type('name', 'AC Daikin Inverter 2 PK (Unit Utama)')
                ->select('condition', $secondCondition->value)
                ->press('Simpan Perubahan')
                ->waitForLocation(route('facility.facilities.index'))
                ->assertSee('Fasilitas berhasil diperbarui.')
                ->assertSee('AC Daikin Inverter 2 PK (Unit Utama)');
        });

        $this->assertDatabaseHas('facilities', [
            'id' => $facility->id,
            'code' => 'FAC-HVAC-0801',
            'name' => 'AC Daikin Inverter 2 PK (Unit Utama)',
            'condition' => $secondCondition->value,
        ]);
    }

    /**
     * UAT-FAC-03-02: Validasi menolak field wajib kosong dan kode fasilitas duplikat.
     */
    public function test_admin_validation_rejects_empty_required_fields_and_duplicate_code(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $location = Location::factory()->create();
        $building = Building::factory()->create(['location_id' => $location->id, 'is_active' => true]);
        $category = FacilityCategory::factory()->create();

        Facility::factory()->create([
            'location_id' => $location->id,
            'building_id' => $building->id,
            'facility_category_id' => $category->id,
            'code' => 'FAC-DUP-001',
            'name' => 'Proyektor Existing',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $location, $building, $category) {
            // 1. Uji field wajib kosong (nonaktifkan validasi HTML5 browser pada form fasilitas)
            $browser->loginAs($admin)
                ->visit(route('facility.facilities.create'))
                ->waitFor('select[name="location_id"]')
                ->script("document.querySelector('form[action*=\"facilities\"]').setAttribute('novalidate', 'novalidate');");

            $browser->clear('code')
                ->clear('name')
                ->press('Simpan Fasilitas')
                ->waitFor('select[name="location_id"]')
                ->assertPathIs('/dashboard/facilities/create');

            // 2. Uji kode fasilitas duplikat
            $browser->script("document.querySelector('form[action*=\"facilities\"]').setAttribute('novalidate', 'novalidate');");

            $browser->select('location_id', (string) $location->id)
                ->waitFor("select[name='building_id'] option[value='{$building->id}']")
                ->select('building_id', (string) $building->id)
                ->type('code', 'FAC-DUP-001')
                ->type('name', 'Proyektor Duplikat Gagal')
                ->select('facility_category_id', (string) $category->id)
                ->press('Simpan Fasilitas')
                ->waitFor('select[name="location_id"]')
                ->assertPathIs('/dashboard/facilities/create');
        });

        $this->assertDatabaseMissing('facilities', [
            'name' => 'Proyektor Duplikat Gagal',
        ]);
    }

    /**
     * UAT-FAC-03-03: Soft-delete fasilitas menghapus dari daftar aktif namun menjaga data di database.
     */
    public function test_admin_can_soft_delete_facility(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $location = Location::factory()->create();
        $building = Building::factory()->create(['location_id' => $location->id, 'is_active' => true]);
        $category = FacilityCategory::factory()->create();

        $activeFacility = Facility::factory()->create([
            'location_id' => $location->id,
            'building_id' => $building->id,
            'facility_category_id' => $category->id,
            'code' => 'FAC-KEEP-01',
            'name' => 'Smart TV Ruang Rapat',
            'is_active' => true,
        ]);

        $deletedFacility = Facility::factory()->create([
            'location_id' => $location->id,
            'building_id' => $building->id,
            'facility_category_id' => $category->id,
            'code' => 'FAC-DEL-99',
            'name' => 'Kipas Dinding Rusak Berat',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $deletedFacility, $activeFacility) {
            $browser->loginAs($admin)
                ->visit(route('facility.facilities.index', ['search' => $deletedFacility->code]))
                ->waitFor('button[title="Hapus"]')
                ->click('button[title="Hapus"]')
                ->acceptDialog()
                ->waitForLocation(route('facility.facilities.index'))
                ->assertSee('Fasilitas berhasil dihapus.')
                ->assertDontSee('Kipas Dinding Rusak Berat')
                ->assertSee($activeFacility->name);
        });

        $this->assertSoftDeleted('facilities', [
            'id' => $deletedFacility->id,
        ]);
    }

    /**
     * UAT-FAC-03-04 & UAT-FAC-03-05: Filter multi-kriteria (Lokasi, Gedung, Kategori, Kondisi, Status)
     * serta isolasi RBAC bagi role Pelapor (facility_user).
     */
    public function test_multi_criteria_filters_and_rbac_isolation_on_facilities(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();

        $loc1 = Location::factory()->create(['name' => 'Kawasan Utara']);
        $loc2 = Location::factory()->create(['name' => 'Kawasan Selatan']);

        $building1 = Building::factory()->create(['location_id' => $loc1->id, 'name' => 'Gedung Utara 1']);
        $building2 = Building::factory()->create(['location_id' => $loc2->id, 'name' => 'Gedung Selatan 2']);

        $cat1 = FacilityCategory::factory()->create(['name' => 'Furnitur']);
        $cat2 = FacilityCategory::factory()->create(['name' => 'Jaringan IT']);

        $secondCondition = FacilityCondition::cases()[1] ?? FacilityCondition::cases()[0];

        Facility::factory()->create([
            'location_id' => $loc1->id,
            'building_id' => $building1->id,
            'facility_category_id' => $cat1->id,
            'code' => 'FAC-FRN-01',
            'name' => 'Meja Dosen Kayu',
            'condition' => 'good',
            'is_active' => true,
        ]);

        $targetFacility = Facility::factory()->create([
            'location_id' => $loc2->id,
            'building_id' => $building2->id,
            'facility_category_id' => $cat2->id,
            'code' => 'FAC-NET-02',
            'name' => 'Access Point Cisco Lantai 2',
            'condition' => $secondCondition->value,
            'is_active' => false,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $reporter, $loc2, $building2, $cat2, $secondCondition, $targetFacility) {
            // 1. Admin menguji filter multi-kriteria
            $browser->loginAs($admin)
                ->visit(route('facility.facilities.index'))
                ->waitFor('select[name="location_id"]')
                ->select('location_id', (string) $loc2->id)
                ->select('building_id', (string) $building2->id)
                ->select('facility_category_id', (string) $cat2->id)
                ->select('condition', $secondCondition->value)
                ->select('is_active', '0')
                ->press('Filter')
                ->waitFor('select[name="location_id"]')
                ->assertSee('FAC-NET-02')
                ->assertSee('Access Point Cisco Lantai 2')
                ->assertDontSee('Meja Dosen Kayu');

            // 2. Uji isolasi RBAC: Pelapor (facility_user) ditolak saat mengakses modul pengelolaan fasilitas
            $browser->loginAs($reporter)
                ->visit(route('facility.facilities.index'))
                ->assertDontSee('Tambah Fasilitas')
                ->assertDontSee('Access Point Cisco Lantai 2');

            $browser->visit(route('facility.facilities.create'))
                ->assertDontSee('Tambah Fasilitas')
                ->assertDontSee('Simpan Fasilitas');

            $browser->visit(route('facility.facilities.edit', $targetFacility))
                ->assertDontSee('Ubah Fasilitas')
                ->assertDontSee('Simpan Perubahan');
        });
    }
}