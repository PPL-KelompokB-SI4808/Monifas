<?php

namespace App\Services\LocationAndCategory\Locations;

use App\Models\AreaZone;
use App\Models\Building;
use App\Models\Location;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class AreaZoneService
{
    /**
     * Get paginated list of area zones with filters.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, AreaZone>
     */
    public function getPaginatedList(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return AreaZone::query()
            ->with(['location'])
            ->withCount(['buildings'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $search = trim((string) $search);
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('pic_name', 'like', "%{$search}%")
                        ->orWhere('block_coordinates', 'like', "%{$search}%");
                });
            })
            ->when(isset($filters['location_id']) && $filters['location_id'] !== '', function ($query) use ($filters) {
                $query->where('location_id', (int) $filters['location_id']);
            })
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '', function ($query) use ($filters) {
                $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get summary statistics for area zones and operational coverage.
     *
     * @return array{total_zones: int, active_zones: int, inactive_zones: int, covered_buildings: int}
     */
    public function getSummaryStats(): array
    {
        return [
            'total_zones' => AreaZone::query()->count(),
            'active_zones' => AreaZone::query()->where('is_active', true)->count(),
            'inactive_zones' => AreaZone::query()->where('is_active', false)->count(),
            'covered_buildings' => Building::query()->whereNotNull('area_zone_id')->count(),
        ];
    }

    /**
     * Get all active locations for dropdown selection.
     *
     * @return Collection<int, Location>
     */
    public function getActiveLocations(): Collection
    {
        return Location::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Create a new area zone.
     *
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): AreaZone
    {
        return AreaZone::create($data);
    }

    /**
     * Update an existing area zone.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(AreaZone $areaZone, array $data): AreaZone
    {
        $areaZone->update($data);

        return $areaZone->fresh(['location', 'buildings']) ?? $areaZone;
    }

    /**
     * Safe deletion of area zone:
     * If it has related buildings, deactivate it instead of soft-deleting.
     */
    public function delete(AreaZone $areaZone): bool
    {
        if ($areaZone->buildings()->exists()) {
            return (bool) $areaZone->update(['is_active' => false]);
        }

        return (bool) $areaZone->delete();
    }

    /**
     * Toggle active status of an area zone.
     */
    public function toggleStatus(AreaZone $areaZone): AreaZone
    {
        $areaZone->update([
            'is_active' => ! $areaZone->is_active,
        ]);

        return $areaZone;
    }

    /**
     * Find area zone by ID with relations.
     */
    public function findById(int $id): ?AreaZone
    {
        return AreaZone::query()
            ->with(['location', 'buildings'])
            ->withCount(['buildings'])
            ->find($id);
    }
}
