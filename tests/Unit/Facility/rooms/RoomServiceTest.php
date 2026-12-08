<?php

use App\DTOs\Facility\RoomData;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use App\Services\Facility\Rooms\RoomService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function () {
    $this->service = new RoomService;
});

it('membuat ruangan baru dari DTO', function () {
    $building = Building::factory()->create();
    $dto = new RoomData(
        buildingId: $building->id,
        code: 'RM-SVC-01',
        name: 'Ruang Service Test',
        floor: 3,
        functionType: 'Laboratorium',
        capacity: 30,
        description: null,
        isActive: true
    );

    $room = $this->service->store($dto);

    expect($room->id)->toBeInt()
        ->and($room->code)->toBe('RM-SVC-01')
        ->and($room->function_type)->toBe('Laboratorium')
        ->and($room->floor)->toBe(3);
});

it('memperbarui data ruangan dari DTO', function () {
    $room = Room::factory()->create(['name' => 'Nama Lama', 'floor' => 1]);
    $dto = new RoomData(
        buildingId: $room->building_id,
        code: $room->code,
        name: 'Nama Baru',
        floor: 2,
        functionType: 'Aula',
        capacity: null,
        description: null,
        isActive: true
    );

    $updated = $this->service->update($room, $dto);

    expect($updated->name)->toBe('Nama Baru')
        ->and($updated->floor)->toBe(2)
        ->and($updated->function_type)->toBe('Aula');
});

it('menghapus ruangan yang tidak memiliki fasilitas', function () {
    $room = Room::factory()->create();

    $result = $this->service->delete($room);

    expect($result)->toBeTrue();
    $this->assertSoftDeleted('rooms', ['id' => $room->id]);
});

it('menonaktifkan ruangan yang masih memiliki fasilitas', function () {
    $room = Room::factory()->create(['is_active' => true]);
    Facility::factory()->create(['room_id' => $room->id]);

    $result = $this->service->delete($room);

    expect($result)->toBeTrue()
        ->and($room->refresh()->is_active)->toBeFalse();
    $this->assertNotSoftDeleted('rooms', ['id' => $room->id]);
});

it('memfilter ruangan berdasarkan gedung', function () {
    $building = Building::factory()->create();
    Room::factory()->create(['building_id' => $building->id, 'name' => 'Ruang A']);
    Room::factory()->create(['name' => 'Ruang B']);

    $result = $this->service->getPaginatedList(['building_id' => $building->id]);

    expect($result->total())->toBe(1)
        ->and($result->first()->name)->toBe('Ruang A');
});

it('memfilter ruangan berdasarkan lantai', function () {
    $building = Building::factory()->create();
    Room::factory()->create(['building_id' => $building->id, 'floor' => 2, 'name' => 'Ruang Lantai 2']);
    Room::factory()->create(['building_id' => $building->id, 'floor' => 3, 'name' => 'Ruang Lantai 3']);

    $result = $this->service->getPaginatedList(['floor' => 2]);

    expect($result->total())->toBe(1)
        ->and($result->first()->floor)->toBe(2);
});

it('memfilter ruangan berdasarkan status aktif', function () {
    Room::factory()->create(['is_active' => true]);
    Room::factory()->inactive()->create();

    $aktif = $this->service->getPaginatedList(['is_active' => '1']);
    $nonaktif = $this->service->getPaginatedList(['is_active' => '0']);

    expect($aktif->total())->toBe(1)
        ->and($nonaktif->total())->toBe(1);
});
