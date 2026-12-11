<?php

use App\Enums\UserRole;
use App\Models\AreaZone;
use App\Models\Building;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->withRole(UserRole::Admin)->create([
        'name' => 'Admin Fasilitas',
        'email' => 'admin-zone@monifas.id',
        'is_active' => true,
    ]);
});

test('tamu tidak dapat mengakses halaman zona sub-kawasan dan dialihkan ke login', function () {
    $this->get(route('location-and-category.area-zones.index'))
        ->assertRedirect('/login');

    $this->get(route('location-and-category.area-zones.create'))
        ->assertRedirect('/login');
});

test('supervisor hanya dapat melihat daftar dan detail zona tanpa akses kelola', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create([
        'is_active' => true,
    ]);
    $zone = AreaZone::factory()->create();

    $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('location-and-category.area-zones.index'))
        ->assertOk();

    $this->withoutVite()
        ->actingAs($supervisor)
        ->get(route('location-and-category.area-zones.show', $zone))
        ->assertOk();

    $this->actingAs($supervisor)
        ->get(route('location-and-category.area-zones.create'))
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->post(route('location-and-category.area-zones.store'), [])
        ->assertForbidden();
});

test('admin dapat melihat halaman daftar zona dan kartu blok zona', function () {
    $location = Location::factory()->create(['name' => 'Kampus Utama']);
    AreaZone::factory()->create([
        'location_id' => $location->id,
        'code' => 'ZONE-UTARA-01',
        'name' => 'Zona Akademik Utara',
        'pic_name' => 'Budi Santoso',
        'operating_hours_start' => '07:30:00',
        'operating_hours_end' => '17:00:00',
    ]);

    $this->withoutVite()
        ->actingAs($this->admin)
        ->get(route('location-and-category.area-zones.index'))
        ->assertOk()
        ->assertSee('Zona Sub-Kawasan & Cakupan Operasional')
        ->assertSee('ZONE-UTARA-01')
        ->assertSee('Zona Akademik Utara')
        ->assertSee('Budi Santoso')
        ->assertSee('07:30');
});

test('admin dapat memfilter daftar zona berdasarkan kata kunci, lokasi, dan status', function () {
    $locationA = Location::factory()->create(['name' => 'Kampus A']);
    $locationB = Location::factory()->create(['name' => 'Kampus B']);

    AreaZone::factory()->create([
        'location_id' => $locationA->id,
        'code' => 'ZONE-ALPHA',
        'name' => 'Zona Alpha',
        'is_active' => true,
    ]);

    AreaZone::factory()->create([
        'location_id' => $locationB->id,
        'code' => 'ZONE-BETA',
        'name' => 'Zona Beta',
        'is_active' => false,
    ]);

    $this->withoutVite()
        ->actingAs($this->admin)
        ->get(route('location-and-category.area-zones.index', [
            'search' => 'Alpha',
            'location_id' => $locationA->id,
            'is_active' => '1',
        ]))
        ->assertOk()
        ->assertSee('ZONE-ALPHA')
        ->assertDontSee('ZONE-BETA');
});

test('admin dapat membuka halaman formulir tambah dan ubah zona', function () {
    $zone = AreaZone::factory()->create();

    $this->withoutVite()
        ->actingAs($this->admin)
        ->get(route('location-and-category.area-zones.create'))
        ->assertOk()
        ->assertSee('Tambah Zona Sub-Kawasan');

    $this->withoutVite()
        ->actingAs($this->admin)
        ->get(route('location-and-category.area-zones.edit', $zone))
        ->assertOk()
        ->assertSee('Ubah Zona: '.$zone->name);
});

test('admin dapat menyimpan data zona sub-kawasan baru', function () {
    $location = Location::factory()->create();

    $payload = [
        'location_id' => $location->id,
        'code' => 'ZONE-BARAT-01',
        'name' => 'Zona Laboratorium Barat',
        'block_coordinates' => '-6.973007, 107.630348',
        'operating_hours_start' => '08:00',
        'operating_hours_end' => '17:30',
        'pic_name' => 'Siti Rahma',
        'pic_contact_phone' => '081234567890',
        'coverage_notes' => 'Patroli rutin tiap 2 jam.',
        'description' => 'Zona khusus lab teknik.',
        'is_active' => '1',
    ];

    $response = $this->actingAs($this->admin)
        ->post(route('location-and-category.area-zones.store'), $payload);

    $response->assertRedirect(route('location-and-category.area-zones.index'));
    $response->assertSessionHas('success', 'Zona sub-kawasan berhasil ditambahkan.');

    $this->assertDatabaseHas('area_zones', [
        'location_id' => $location->id,
        'code' => 'ZONE-BARAT-01',
        'name' => 'Zona Laboratorium Barat',
        'operating_hours_start' => '08:00',
        'operating_hours_end' => '17:30',
        'pic_name' => 'Siti Rahma',
        'is_active' => 1,
    ]);
});

test('penyimpanan zona gagal jika data wajib kosong atau format jam operasional tidak valid', function () {
    $location = Location::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('location-and-category.area-zones.store'), [])
        ->assertSessionHasErrors([
            'location_id',
            'code',
            'name',
            'operating_hours_start',
            'operating_hours_end',
            'pic_name',
            'pic_contact_phone',
        ]);

    $this->actingAs($this->admin)
        ->post(route('location-and-category.area-zones.store'), [
            'location_id' => $location->id,
            'code' => 'ZONE-TIME-ERR',
            'name' => 'Zona Jam Salah',
            'operating_hours_start' => '17:00',
            'operating_hours_end' => '08:00',
            'pic_name' => 'Andi',
            'pic_contact_phone' => '08123456789',
        ])
        ->assertSessionHasErrors(['operating_hours_end']);

    $this->actingAs($this->admin)
        ->post(route('location-and-category.area-zones.store'), [
            'location_id' => $location->id,
            'code' => 'ZONE-FORMAT-ERR',
            'name' => 'Zona Format Salah',
            'operating_hours_start' => '08:00:00',
            'operating_hours_end' => '25:99',
            'pic_name' => 'Andi',
            'pic_contact_phone' => '08123456789',
        ])
        ->assertSessionHasErrors(['operating_hours_start', 'operating_hours_end']);
});

test('penyimpanan zona gagal jika kode zona sudah digunakan', function () {
    $location = Location::factory()->create();
    AreaZone::factory()->create(['code' => 'ZONE-DUP']);

    $this->actingAs($this->admin)
        ->post(route('location-and-category.area-zones.store'), [
            'location_id' => $location->id,
            'code' => 'ZONE-DUP',
            'name' => 'Zona Duplikat',
            'operating_hours_start' => '08:00',
            'operating_hours_end' => '17:00',
            'pic_name' => 'Andi',
            'pic_contact_phone' => '08123456789',
        ])
        ->assertSessionHasErrors(['code']);
});

test('admin dapat memperbarui data zona sub-kawasan', function () {
    $location = Location::factory()->create();
    $zone = AreaZone::factory()->create([
        'location_id' => $location->id,
        'code' => 'ZONE-UPD-01',
        'name' => 'Zona Lama',
    ]);

    $response = $this->actingAs($this->admin)
        ->put(route('location-and-category.area-zones.update', $zone), [
            'location_id' => $location->id,
            'code' => 'ZONE-UPD-01',
            'name' => 'Zona Baru Diperbarui',
            'block_coordinates' => 'Blok B1 - B3',
            'operating_hours_start' => '07:00',
            'operating_hours_end' => '18:00',
            'pic_name' => 'Dewi Lestari',
            'pic_contact_phone' => '089876543210',
            'coverage_notes' => 'Cakupan diperluas',
            'is_active' => '1',
        ]);

    $response->assertRedirect(route('location-and-category.area-zones.index'));
    $response->assertSessionHas('success', 'Zona sub-kawasan berhasil diperbarui.');

    $this->assertDatabaseHas('area_zones', [
        'id' => $zone->id,
        'name' => 'Zona Baru Diperbarui',
        'pic_name' => 'Dewi Lestari',
    ]);
});

test('admin dapat menghapus zona tanpa gedung dan menonaktifkan zona yang memiliki gedung', function () {
    $emptyZone = AreaZone::factory()->create();
    $occupiedZone = AreaZone::factory()->create(['is_active' => true]);
    Building::factory()->create([
        'location_id' => $occupiedZone->location_id,
        'area_zone_id' => $occupiedZone->id,
    ]);

    $this->actingAs($this->admin)
        ->delete(route('location-and-category.area-zones.destroy', $emptyZone))
        ->assertRedirect(route('location-and-category.area-zones.index'));

    $this->assertSoftDeleted('area_zones', ['id' => $emptyZone->id]);

    $this->actingAs($this->admin)
        ->delete(route('location-and-category.area-zones.destroy', $occupiedZone))
        ->assertRedirect(route('location-and-category.area-zones.index'));

    expect($occupiedZone->fresh()->is_active)->toBeFalse();
    expect($occupiedZone->fresh()->deleted_at)->toBeNull();
});

test('admin dapat mengubah status keaktifan zona melalui toggleStatus', function () {
    $zone = AreaZone::factory()->create(['is_active' => true]);

    $this->actingAs($this->admin)
        ->from(route('location-and-category.area-zones.index'))
        ->patch(route('location-and-category.area-zones.toggle-status', $zone))
        ->assertRedirect(route('location-and-category.area-zones.index'));

    expect($zone->fresh()->is_active)->toBeFalse();
});

test('tautan sidebar Area Zones tampil untuk admin dan tidak tampil untuk pengguna fasilitas', function () {
    $this->withoutVite()
        ->actingAs($this->admin)
        ->get(route('location-and-category.area-zones.index'))
        ->assertOk()
        ->assertSee('Area Zones')
        ->assertSee(route('location-and-category.area-zones.index'), false);

    $userRole = Role::factory()->create(['slug' => UserRole::FacilityUser->value, 'name' => UserRole::FacilityUser->label()]);
    $facilityUser = User::factory()->create(['role_id' => $userRole->id, 'is_active' => true]);

    $this->withoutVite()
        ->actingAs($facilityUser)
        ->get(route('reporting.reports.index'))
        ->assertOk()
        ->assertDontSee(route('location-and-category.area-zones.index'), false);
});
