<?php

namespace App\Services\Facility\Facilities;

use App\DTOs\Facility\FacilityData;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\Room;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class FacilityService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Facility>
     */
    public function getPaginatedList(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return Facility::query()
            ->with(['location', 'building', 'room', 'category'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                // Dikelompokkan agar OR tidak membatalkan filter lain.
                $query->where(function (Builder $group) use ($search): void {
                    $group->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($filters['location_id'] ?? null, fn (Builder $query, $id) => $query->where('location_id', $id))
            ->when($filters['building_id'] ?? null, fn (Builder $query, $id) => $query->where('building_id', $id))
            ->when($filters['facility_category_id'] ?? null, fn (Builder $query, $id) => $query->where('facility_category_id', $id))
            ->when($filters['condition'] ?? null, fn (Builder $query, $condition) => $query->where('condition', $condition))
            ->when(
                ($filters['is_active'] ?? '') !== '',
                fn (Builder $query) => $query->where('is_active', (bool) $filters['is_active'])
            )
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Data pilihan untuk filter dan form.
     *
     * @return array{locations: Collection<int, Location>, buildings: Collection<int, Building>, rooms: Collection<int, Room>, categories: Collection<int, FacilityCategory>}
     */
    public function getFormOptions(): array
    {
        return [
            'locations' => Location::query()->orderBy('name')->get(['id', 'name']),
            'buildings' => Building::query()->orderBy('name')->get(['id', 'name', 'location_id']),
            'rooms' => Room::query()->orderBy('name')->get(['id', 'name', 'building_id']),
            'categories' => FacilityCategory::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    public function loadDetail(Facility $facility): Facility
    {
        return $facility->load(['location', 'building', 'room', 'category']);
    }

    public function store(FacilityData $data): Facility
    {
        return Facility::create($data->toArray());
    }

    public function update(Facility $facility, FacilityData $data): Facility
    {
        $facility->update($data->toArray());

        return $facility;
    }

    public function delete(Facility $facility): bool
    {
        return (bool) $facility->delete();
    }
}
