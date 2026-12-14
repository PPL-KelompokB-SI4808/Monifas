<?php

namespace Tests\Browser\Facility;

use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RoomTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * UAT-FAC-02-01: Admin dapat menambah dan mengubah data ruangan tertaut gedung.
     */
    public function test_admin_can_create_and_update_room(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $location = Location::factory()->create(['name' => 'Kampus Bojongsoang']);
        $building = Building::factory()->create([
            'location_id' => $location->id,
            'code' => 'BLD-TULT',
            'name' => 'Gedung TULT',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $building) {
            // 1. Tambah Ruangan (Happy Path)
            $browser->loginAs($admin)
                ->visit(route('facility.rooms.create'))
                ->waitFor('select[name="building_id"]')
                ->select('building_id', (string) $building->id)
                ->type('code', 'RM-TULT-0801')
                ->type('name', 'Laboratorium Rekayasa Perangkat Lunak')
                ->clear('floor')
                ->type('floor', '8')
                ->type('capacity', '40')
                ->select('function_type', 'Laboratorium')
                ->type('description', 'Lab praktikum pemrograman dan pengujian sistem')
                ->press('Simpan Ruangan')
                ->waitForLocation(route('facility.rooms.index'))
                ->assertSee('Ruangan berhasil ditambahkan.')
                ->assertSee('RM-TULT-0801')
                ->assertSee('Laboratorium Rekayasa Perangkat Lunak')
                ->assertSee('Gedung TULT')
                ->assertSee('Lantai 8')
                ->assertSee('40 org');
        });

        $this->assertDatabaseHas('rooms', [
            'building_id' => $building->id,
            'code' => 'RM-TULT-0801',
            'name' => 'Laboratorium Rekayasa Perangkat Lunak',
            'floor' => 8,
            'capacity' => 40,
            'function_type' => 'Laboratorium',
            'is_active' => 1,
        ]);

        $room = Room::where('code', 'RM-TULT-0801')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $room) {
            // 2. Ubah Ruangan (Happy Path)
            $browser->loginAs($admin)
                ->visit(route('facility.rooms.index'))
                ->waitFor('a[title="Ubah"]')
                ->click('a[title="Ubah"]')
                ->waitForLocation(route('facility.rooms.edit', $room))
                ->clear('name')
                ->type('name', 'Lab Enterprise Architecture & Testing')
                ->clear('floor')
                ->type('floor', '9')
                ->clear('capacity')
                ->type('capacity', '45')
                ->select('function_type', 'Ruang Kelas')
                ->press('Perbarui Ruangan')
                ->waitForLocation(route('facility.rooms.index'))
                ->assertSee('Ruangan berhasil diperbarui.')
                ->assertSee('Lab Enterprise Architecture & Testing')
                ->assertSee('Lantai 9')
                ->assertSee('45 org');
        });

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'code' => 'RM-TULT-0801',
            'name' => 'Lab Enterprise Architecture & Testing',
            'floor' => 9,
            'capacity' => 45,
            'function_type' => 'Ruang Kelas',
        ]);
    }

    /**
     * UAT-FAC-02-02: Validasi menolak field wajib kosong, lantai/kapasitas invalid (< 1), dan kode ruangan duplikat.
     */
    public function test_admin_validation_rejects_empty_invalid_numbers_and_duplicate_code(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $building = Building::factory()->create(['is_active' => true]);

        Room::factory()->create([
            'building_id' => $building->id,
            'code' => 'RM-DUP01',
            'name' => 'Ruang Existing',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $building) {
            // 1. Uji field wajib kosong (nonaktifkan validasi HTML5 browser pada form ruangan)
            $browser->loginAs($admin)
                ->visit(route('facility.rooms.create'))
                ->waitFor('select[name="building_id"]')
                ->script("document.querySelector('form[action*=\"rooms\"]').setAttribute('novalidate', 'novalidate');");

            $browser->clear('code')
                ->clear('name')
                ->clear('floor')
                ->press('Simpan Ruangan')
                ->waitFor('select[name="building_id"]')
                ->assertPathIs('/dashboard/rooms/create');

            // 2. Uji kode ruangan duplikat, lantai = 0, dan kapasitas = 0
            $browser->script("document.querySelector('form[action*=\"rooms\"]').setAttribute('novalidate', 'novalidate');");

            $browser->select('building_id', (string) $building->id)
                ->type('code', 'RM-DUP01')
                ->type('name', 'Ruang Duplikat Gagal')
                ->clear('floor')
                ->type('floor', '0')
                ->clear('capacity')
                ->type('capacity', '0')
                ->select('function_type', 'Ruang Kelas')
                ->press('Simpan Ruangan')
                ->waitFor('select[name="building_id"]')
                ->assertPathIs('/dashboard/rooms/create');
        });

        $this->assertDatabaseMissing('rooms', [
            'name' => 'Ruang Duplikat Gagal',
        ]);
    }

    /**
     * UAT-FAC-02-03: Soft-delete ruangan kosong vs safe deactivation ruangan berfasilitas,
     * serta memastikan ruangan terhapus/nonaktif tidak muncul di dropdown laporan publik.
     */
    public function test_room_deletion_handles_soft_delete_and_safe_deactivation(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $building = Building::factory()->create(['is_active' => true]);

        $activeRoom = Room::factory()->create([
            'building_id' => $building->id,
            'code' => 'RM-AKTIF',
            'name' => 'Ruang Kuliah Aktif',
            'is_active' => true,
        ]);

        $emptyRoom = Room::factory()->create([
            'building_id' => $building->id,
            'code' => 'RM-KOSONG',
            'name' => 'Ruang Kosong Dihapus',
            'is_active' => true,
        ]);

        $occupiedRoom = Room::factory()->create([
            'building_id' => $building->id,
            'code' => 'RM-FASIL',
            'name' => 'Ruang Berfasilitas Aktif',
            'is_active' => true,
        ]);

        if (class_exists(\Database\Factories\FacilityFactory::class)) {
            Facility::factory()->create([
                'room_id' => $occupiedRoom->id,
            ]);
        }

        $this->browse(function (Browser $browser) use ($admin, $emptyRoom, $occupiedRoom) {
            // 1. Hapus ruangan tanpa fasilitas -> ter-soft-delete & hilang dari tabel
            $browser->loginAs($admin)
                ->visit(route('facility.rooms.index', ['search' => $emptyRoom->code]))
                ->waitFor('button[title="Hapus"]')
                ->click('button[title="Hapus"]')
                ->acceptDialog()
                ->waitForLocation(route('facility.rooms.index'))
                ->assertSee('Ruangan berhasil dihapus atau dinonaktifkan.')
                ->assertDontSee('Ruang Kosong Dihapus');

            // 2. Hapus ruangan yang memiliki fasilitas -> dinonaktifkan (is_active = false)
            $browser->visit(route('facility.rooms.index', ['search' => $occupiedRoom->code]))
                ->waitFor('button[title="Hapus"]')
                ->click('button[title="Hapus"]')
                ->acceptDialog()
                ->waitForLocation(route('facility.rooms.index'))
                ->assertSee('Ruangan berhasil dihapus atau dinonaktifkan.');
        });

        $this->assertSoftDeleted('rooms', [
            'id' => $emptyRoom->id,
        ]);

        if (class_exists(\Database\Factories\FacilityFactory::class)) {
            $this->assertDatabaseHas('rooms', [
                'id' => $occupiedRoom->id,
                'is_active' => 0,
            ]);
        }

        // 3. Endpoint dropdown ruangan laporan publik hanya menampilkan ruangan aktif
        $this->browse(function (Browser $browser) use ($building, $activeRoom, $emptyRoom, $occupiedRoom) {
            $browser->visit(route('reporting.public.rooms', ['building_id' => $building->id]))
                ->assertSee($activeRoom->name)
                ->assertDontSee($emptyRoom->name)
                ->assertDontSee($occupiedRoom->name);
        });
    }

    /**
     * UAT-FAC-02-04 & UAT-FAC-02-05: Filter bertingkat (Kawasan -> Gedung -> Lantai -> Status)
     * serta isolasi RBAC bagi role Pelapor (facility_user).
     */
    public function test_hierarchical_filters_and_rbac_isolation_on_rooms(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $reporter = User::factory()->withRole(UserRole::FacilityUser)->create();

        $loc1 = Location::factory()->create(['name' => 'Kawasan A']);
        $loc2 = Location::factory()->create(['name' => 'Kawasan B']);

        $building1 = Building::factory()->create([
            'location_id' => $loc1->id,
            'name' => 'Gedung Alpha',
            'is_active' => true,
        ]);

        $building2 = Building::factory()->create([
            'location_id' => $loc2->id,
            'name' => 'Gedung Beta',
            'is_active' => true,
        ]);

        Room::factory()->create([
            'building_id' => $building1->id,
            'code' => 'RM-A101',
            'name' => 'Ruang Rapat Alpha',
            'floor' => 1,
            'is_active' => true,
        ]);

        $targetRoom = Room::factory()->create([
            'building_id' => $building2->id,
            'code' => 'RM-B305',
            'name' => 'Aula Utama Beta',
            'floor' => 3,
            'is_active' => false,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $reporter, $loc2, $building2, $targetRoom) {
            // 1. Admin menguji filter bertingkat: Kawasan -> Gedung -> Lantai -> Status Nonaktif
            $browser->loginAs($admin)
                ->visit(route('facility.rooms.index'))
                ->waitFor('select[name="location_id"]')
                ->select('location_id', (string) $loc2->id)
                ->select('building_id', (string) $building2->id)
                ->type('floor', '3')
                ->select('is_active', '0')
                ->press('Filter')
                ->waitFor('select[name="location_id"]')
                ->assertSee('RM-B305')
                ->assertSee('Aula Utama Beta')
                ->assertDontSee('Ruang Rapat Alpha');

            // 2. Uji isolasi RBAC: Pelapor (facility_user) ditolak saat mengakses modul pengelolaan ruangan
            $browser->loginAs($reporter)
                ->visit(route('facility.rooms.index'))
                ->assertDontSee('Tambah Ruangan')
                ->assertDontSee('Aula Utama Beta');

            $browser->visit(route('facility.rooms.create'))
                ->assertDontSee('Tambah Ruangan Baru')
                ->assertDontSee('Simpan Ruangan');

            $browser->visit(route('facility.rooms.edit', $targetRoom))
                ->assertDontSee('Perbarui Informasi Ruangan')
                ->assertDontSee('Perbarui Ruangan');
        });
    }
}