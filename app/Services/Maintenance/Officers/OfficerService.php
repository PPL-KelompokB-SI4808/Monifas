<?php

namespace App\Services\Maintenance\Officers;

use App\Enums\OfficerAvailability;
use App\Models\Assignment;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

class OfficerService
{
    /**
     * Get all maintenance officers.
     *
     * @return Collection<int, MaintenanceOfficer>
     */
    public function getAllOfficers(): Collection
    {
        return MaintenanceOfficer::with('user')->latest('id')->get();
    }

    /**
     * Get paginated maintenance officers.
     *
     * @return LengthAwarePaginator<int, MaintenanceOfficer>
     */
    public function paginateOfficers(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return MaintenanceOfficer::query()
            ->with(['user', 'skills', 'zones'])
            ->when(isset($filters['skill_id']), function (Builder $query) use ($filters): void {
                $query->whereHas('skills', function (Builder $skills) use ($filters): void {
                    $skills->where('facility_categories.id', $filters['skill_id']);
                });
            })
            ->when(isset($filters['zone_id']), function (Builder $query) use ($filters): void {
                $query->whereHas('zones', function (Builder $zones) use ($filters): void {
                    $zones->where('locations.id', $filters['zone_id']);
                });
            })
            ->when(isset($filters['availability_status']), function (Builder $query) use ($filters): void {
                $query->where('availability_status', $filters['availability_status']);
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get active facility categories available as officer skills.
     *
     * @return Collection<int, FacilityCategory>
     */
    public function getAvailableSkills(): Collection
    {
        return FacilityCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Get active locations available as officer work areas.
     *
     * @return Collection<int, Location>
     */
    public function getAvailableZones(): Collection
    {
        return Location::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Load the relations displayed on the officer detail page.
     */
    public function getOfficerDetails(MaintenanceOfficer $officer): MaintenanceOfficer
    {
        return $officer->load(['user', 'skills', 'zones']);
    }

    /**
     * Create a maintenance officer.
     *
     * @param  array<string, mixed>  $data
     */
    public function createOfficer(array $data): MaintenanceOfficer
    {
        $skillIds = array_values(array_map('intval', $data['skill_ids'] ?? []));
        $zoneIds = array_values(array_map('intval', $data['zone_ids'] ?? []));
        unset($data['skill_ids'], $data['zone_ids']);

        return DB::transaction(function () use ($data, $skillIds, $zoneIds): MaintenanceOfficer {
            $officer = MaintenanceOfficer::create($data);
            $this->syncSkills($officer, $skillIds);
            $this->syncZones($officer, $zoneIds);

            return $officer->refresh();
        });
    }

    /**
     * Update a maintenance officer.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateOfficer(MaintenanceOfficer $officer, array $data): MaintenanceOfficer
    {
        $skillIds = array_values(array_map('intval', $data['skill_ids'] ?? []));
        $zoneIds = array_values(array_map('intval', $data['zone_ids'] ?? []));
        unset($data['skill_ids'], $data['zone_ids']);

        return DB::transaction(function () use ($officer, $data, $skillIds, $zoneIds): MaintenanceOfficer {
            $officer->update($data);
            $this->syncSkills($officer, $skillIds);
            $this->syncZones($officer, $zoneIds);

            return $officer->refresh();
        });
    }

    /**
     * Soft delete a maintenance officer.
     */
    public function deleteOfficer(MaintenanceOfficer $officer): bool
    {
        return (bool) $officer->delete();
    }

    /**
     * Toggle between available and unavailable; busy officers remain busy.
     */
    public function toggleAvailability(MaintenanceOfficer $officer): bool
    {
        $availabilityStatus = $officer->getAttribute('availability_status');

        if (is_string($availabilityStatus)) {
            $availabilityStatus = OfficerAvailability::from($availabilityStatus);
        }

        if (! $availabilityStatus instanceof OfficerAvailability) {
            throw new UnexpectedValueException('Status ketersediaan petugas tidak valid.');
        }

        $officer->availability_status = match ($availabilityStatus) {
            OfficerAvailability::Available => OfficerAvailability::Unavailable->value,
            OfficerAvailability::Unavailable => OfficerAvailability::Available->value,
            OfficerAvailability::Busy => OfficerAvailability::Busy->value,
        };

        return $officer->save();
    }

    /**
     * Synchronize an officer's skills.
     *
     * @param  array<int, int>  $skillIds
     */
    public function syncSkills(MaintenanceOfficer $officer, array $skillIds): void
    {
        $officer->skills()->sync($skillIds);
    }

    /**
     * Synchronize an officer's zones.
     *
     * @param  array<int, int>  $zoneIds
     */
    public function syncZones(MaintenanceOfficer $officer, array $zoneIds): void
    {
        $zoneSyncData = [];

        foreach ($zoneIds as $zoneId) {
            $zoneSyncData[$zoneId] = ['area_zone_id' => null];
        }

        $officer->zones()->sync($zoneSyncData);
    }

    /**
     * Get an officer's assignment history, including completed assignments.
     *
     * @return LengthAwarePaginator<int, Assignment>
     */
    public function getHistory(MaintenanceOfficer $officer, int $perPage = 15): LengthAwarePaginator
    {
        return $officer->assignments()
            ->with('report')
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
