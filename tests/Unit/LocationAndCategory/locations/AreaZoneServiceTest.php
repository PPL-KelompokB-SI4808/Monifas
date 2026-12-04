<?php

use App\Models\AreaZone;
use App\Models\Building;
use App\Models\Location;
use App\Services\LocationAndCategory\Locations\AreaZoneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->service = new AreaZoneService;
});

test('service dapat membuat zona sub-kawasan baru', function () {
    $location = Location::factory()->create();

    $zone = $this->service->store([
        'location_id' => $location->id,
        'code' => 'ZONE-SVC-01',
        'name' => 'Zona Riset Utama',
        'block_coordinates' => '-6.973, 107.630',
        'operating_hours_start' => '08:00',
        'operating_hours_end' => '17:00',
        'pic_name' => 'Rudi Hartono',
        'pic_contact_phone' => '08111222333',
        'coverage_notes' => 'Area gedung riset.',
        'is_active' => true,
    ]);

    expect($zone)->toBeInstanceOf(AreaZone::class);
    expect($zone->location_id)->toBe($location->id);
    expect($zone->code)->toBe('ZONE-SVC-01');
    expect($zone->is_active)->toBeTrue();

    $this->assertDatabaseHas('area_zones', [
        'code' => 'ZONE-SVC-01',
        'name' => 'Zona Riset Utama',
    ]);
});

test('service dapat memperbarui data zona sub-kawasan', function () {
    $zone = AreaZone::factory()->create([
        'code' => 'ZONE-OLD',
        'name' => 'Nama Zona Lama',
        'is_active' => true,
    ]);

    $updated = $this->service->update($zone, [
        'code' => 'ZONE-NEW',
        'name' => 'Nama Zona Baru',
        'is_active' => false,
    ]);

    expect($updated->code)->toBe('ZONE-NEW');
    expect($updated->name)->toBe('Nama Zona Baru');
    expect($updated->is_active)->toBeFalse();
});

test('service dapat menghapus zona tanpa gedung secara aman (soft delete)', function () {
    $zone = AreaZone::factory()->create();

    $result = $this->service->delete($zone);

    expect($result)->toBeTrue();
    $this->assertSoftDeleted('area_zones', ['id' => $zone->id]);
});

test('service menonaktifkan zona jika masih memiliki gedung terkait', function () {
    $zone = AreaZone::factory()->create(['is_active' => true]);
    Building::factory()->create([
        'location_id' => $zone->location_id,
        'area_zone_id' => $zone->id,
    ]);

    $result = $this->service->delete($zone);

    expect($result)->toBeTrue();
    expect($zone->fresh()->is_active)->toBeFalse();
    expect($zone->fresh()->deleted_at)->toBeNull();
});

test('service dapat membalikkan status keaktifan zona', function () {
    $zone = AreaZone::factory()->create(['is_active' => true]);

    $this->service->toggleStatus($zone);
    expect($zone->fresh()->is_active)->toBeFalse();

    $this->service->toggleStatus($zone);
    expect($zone->fresh()->is_active)->toBeTrue();
});

test('service dapat menghitung ringkasan statistik zona dan cakupan gedung', function () {
    $activeZone = AreaZone::factory()->create(['is_active' => true]);
    AreaZone::factory()->create(['is_active' => false]);

    Building::factory()->count(2)->create([
        'location_id' => $activeZone->location_id,
        'area_zone_id' => $activeZone->id,
    ]);
    Building::factory()->create([
        'location_id' => $activeZone->location_id,
        'area_zone_id' => null,
    ]);

    $stats = $this->service->getSummaryStats();

    expect($stats)->toBe([
        'total_zones' => 2,
        'active_zones' => 1,
        'inactive_zones' => 1,
        'covered_buildings' => 2,
    ]);
});

test('service dapat memfilter daftar zona paginasi dan memuat detail zona', function () {
    $location = Location::factory()->create(['is_active' => true]);
    $zone = AreaZone::factory()->create([
        'location_id' => $location->id,
        'code' => 'ZONE-FILTER',
        'name' => 'Zona Khusus Filter',
        'is_active' => true,
    ]);
    AreaZone::factory()->create(['code' => 'ZONE-OTHER', 'is_active' => false]);

    $list = $this->service->getPaginatedList([
        'search' => 'Khusus',
        'location_id' => $location->id,
        'is_active' => '1',
    ]);

    expect($list->total())->toBe(1);
    expect($list->first()->id)->toBe($zone->id);

    $found = $this->service->findById($zone->id);
    expect($found)->not->toBeNull();
    expect($found->relationLoaded('location'))->toBeTrue();
    expect($found->relationLoaded('buildings'))->toBeTrue();
});
