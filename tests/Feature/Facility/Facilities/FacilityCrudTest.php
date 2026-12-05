<?php

use App\Enums\FacilityCondition;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function facilityPayload(array $overrides = []): array
{
    $building = Building::factory()->create();
    $room = Room::factory()->create(['building_id' => $building->id]);

    return array_merge([
        'location_id' => $building->location_id,
        'building_id' => $building->id,
        'room_id' => $room->id,
        'facility_category_id' => FacilityCategory::factory()->create()->id,
        'code' => 'FAC-TEST-001',
        'name' => 'AC Ruang Uji',
        'specifications' => 'Inverter 2 PK',
        'condition' => FacilityCondition::MinorDamage->value,
        'is_active' => '0',
    ], $overrides);
}

beforeEach(function () {
    $this->admin = User::factory()->withRole(UserRole::Admin)->create();
});

it('menampilkan halaman daftar, tambah, detail, dan ubah', function () {
    $facility = Facility::factory()->create();

    $this->actingAs($this->admin)->get(route('facility.facilities.index'))
        ->assertOk()->assertSee($facility->name)->assertDontSee('under active development');
    $this->actingAs($this->admin)->get(route('facility.facilities.create'))->assertOk();
    $this->actingAs($this->admin)->get(route('facility.facilities.show', $facility))->assertOk()->assertSee($facility->code);
    $this->actingAs($this->admin)->get(route('facility.facilities.edit', $facility))->assertOk()->assertSee($facility->code);
});

it('menyimpan seluruh kolom fasilitas baru', function () {
    $payload = facilityPayload();

    $this->actingAs($this->admin)->post(route('facility.facilities.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('facility.facilities.index'));

    $this->assertDatabaseHas('facilities', [
        'code' => 'FAC-TEST-001',
        'facility_category_id' => $payload['facility_category_id'],
        'room_id' => $payload['room_id'],
        'specifications' => 'Inverter 2 PK',
        'condition' => 'minor_damage',
        'is_active' => false,
    ]);
});

it('memperbarui fasilitas dengan kode yang sama', function () {
    $facility = Facility::factory()->create(['code' => 'FAC-TEST-001']);
    $payload = facilityPayload(['name' => 'Nama Baru']);

    $this->actingAs($this->admin)->put(route('facility.facilities.update', $facility), $payload)
        ->assertSessionHasNoErrors();

    expect($facility->refresh()->name)->toBe('Nama Baru');
});

it('menolak kondisi tidak dikenal serta gedung dan ruangan yang tidak cocok', function () {
    $payload = facilityPayload([
        'condition' => 'hancur',
        'room_id' => Room::factory()->create()->id,
        'location_id' => Building::factory()->create()->location_id,
    ]);

    $this->actingAs($this->admin)->post(route('facility.facilities.store'), $payload)
        ->assertSessionHasErrors(['condition', 'room_id', 'building_id']);

    expect(Facility::count())->toBe(0);
});

it('menghapus fasilitas secara soft delete', function () {
    $facility = Facility::factory()->create();

    $this->actingAs($this->admin)->delete(route('facility.facilities.destroy', $facility))
        ->assertRedirect(route('facility.facilities.index'));

    $this->assertSoftDeleted($facility);
});

it('menolak pengguna tanpa izin', function () {
    $user = User::factory()->withRole(UserRole::FacilityUser)->create();

    $this->actingAs($user)->get(route('facility.facilities.index'))->assertForbidden();
    $this->actingAs($user)->post(route('facility.facilities.store'), facilityPayload())->assertForbidden();
});
