<?php

use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function roomPayload(array $overrides = []): array
{
    $building = Building::factory()->create();

    return array_merge([
        'building_id' => $building->id,
        'code' => 'RM-TEST-01',
        'name' => 'Ruang Ujian A',
        'floor' => 2,
        'function_type' => 'Ruang Kelas',
        'capacity' => 40,
        'description' => 'Ruang ujian kapasitas 40 orang',
        'is_active' => '1',
    ], $overrides);
}

beforeEach(function () {
    $this->admin = User::factory()->withRole(UserRole::Admin)->create();
});

it('menampilkan halaman daftar, tambah, detail, dan ubah', function () {
    $room = Room::factory()->create();

    $this->actingAs($this->admin)->get(route('facility.rooms.index'))
        ->assertOk()
        ->assertSee($room->name)
        ->assertDontSee('under active development');

    $this->actingAs($this->admin)->get(route('facility.rooms.create'))->assertOk();
    $this->actingAs($this->admin)->get(route('facility.rooms.show', $room))->assertOk()->assertSee($room->code);
    $this->actingAs($this->admin)->get(route('facility.rooms.edit', $room))->assertOk()->assertSee($room->code);
});

it('menyimpan seluruh kolom ruangan baru', function () {
    $payload = roomPayload();

    $this->actingAs($this->admin)->post(route('facility.rooms.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('facility.rooms.index'));

    $this->assertDatabaseHas('rooms', [
        'code' => 'RM-TEST-01',
        'name' => 'Ruang Ujian A',
        'floor' => 2,
        'function_type' => 'Ruang Kelas',
        'capacity' => 40,
        'is_active' => true,
    ]);
});

it('memperbarui ruangan dengan kode yang sama', function () {
    $room = Room::factory()->create(['code' => 'RM-TEST-01']);
    $payload = roomPayload(['building_id' => $room->building_id, 'name' => 'Ruang Seminar B']);

    $this->actingAs($this->admin)->put(route('facility.rooms.update', $room), $payload)
        ->assertSessionHasNoErrors();

    expect($room->refresh()->name)->toBe('Ruang Seminar B');
});

it('menolak kode yang sudah dipakai ruangan lain', function () {
    Room::factory()->create(['code' => 'RM-DUPLIKAT']);
    $payload = roomPayload(['code' => 'RM-DUPLIKAT']);

    $this->actingAs($this->admin)->post(route('facility.rooms.store'), $payload)
        ->assertSessionHasErrors('code');
});

it('menolak gedung yang tidak ada', function () {
    $payload = roomPayload(['building_id' => 99999]);

    $this->actingAs($this->admin)->post(route('facility.rooms.store'), $payload)
        ->assertSessionHasErrors('building_id');
});

it('menghapus ruangan tanpa fasilitas secara soft delete', function () {
    $room = Room::factory()->create();

    $this->actingAs($this->admin)->delete(route('facility.rooms.destroy', $room))
        ->assertRedirect(route('facility.rooms.index'));

    $this->assertSoftDeleted($room);
});

it('menonaktifkan ruangan yang masih memiliki fasilitas, bukan menghapus', function () {
    $room = Room::factory()->create(['is_active' => true]);
    Facility::factory()->create(['room_id' => $room->id]);

    $this->actingAs($this->admin)->delete(route('facility.rooms.destroy', $room))
        ->assertRedirect(route('facility.rooms.index'));

    expect($room->refresh()->is_active)->toBeFalse();
    $this->assertNotSoftDeleted($room);
});

it('filter berdasarkan gedung mengembalikan ruangan yang sesuai', function () {
    $building = Building::factory()->create();
    $roomDalam = Room::factory()->create(['building_id' => $building->id, 'name' => 'Ruang Dalam']);
    $roomLuar = Room::factory()->create(['name' => 'Ruang Luar']);

    $this->actingAs($this->admin)
        ->get(route('facility.rooms.index', ['building_id' => $building->id]))
        ->assertOk()
        ->assertSee('Ruang Dalam')
        ->assertDontSee('Ruang Luar');
});

it('menolak pengguna tanpa izin', function () {
    $user = User::factory()->withRole(UserRole::FacilityUser)->create();

    $this->actingAs($user)->get(route('facility.rooms.index'))->assertForbidden();
    $this->actingAs($user)->post(route('facility.rooms.store'), roomPayload())->assertForbidden();
});
