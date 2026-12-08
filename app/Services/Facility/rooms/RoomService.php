<?php

namespace App\Services\Facility\Rooms;

use App\DTOs\Facility\RoomData;
use App\Models\Room;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RoomService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPaginatedList(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Room::query()
            ->with(['building.location'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('function_type', 'like', "%{$search}%");
                });
            })
            ->when($filters['location_id'] ?? null, function ($query, $locationId) {
                // Filter bertingkat: Kawasan -> Gedung -> Ruangan
                $query->whereHas('building', function ($q) use ($locationId) {
                    $q->where('location_id', $locationId);
                });
            })
            ->when($filters['building_id'] ?? null, function ($query, $buildingId) {
                $query->where('building_id', $buildingId);
            })
            ->when($filters['floor'] ?? null, function ($query, $floor) {
                $query->where('floor', $floor);
            })
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '', function ($query) use ($filters) {
                $query->where('is_active', (bool) $filters['is_active']);
            })
            ->latest()
            ->paginate($perPage);
    }

    public function store(RoomData $dto): Room
    {
        return Room::create($dto->toArray());
    }

    public function update(Room $room, RoomData $dto): Room
    {
        $room->update($dto->toArray());

        return $room;
    }

    public function delete(Room $room): bool
    {
        // Jika ruangan masih memiliki fasilitas aktif, nonaktifkan saja (safe deactivation)
        if ($room->facilities()->exists()) {
            return (bool) $room->update(['is_active' => false]);
        }

        return (bool) $room->delete();
    }
}
