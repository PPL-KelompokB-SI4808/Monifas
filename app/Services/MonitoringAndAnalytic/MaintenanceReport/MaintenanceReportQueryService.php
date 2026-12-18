<?php

namespace App\Services\MonitoringAndAnalytic\MaintenanceReport;

use App\Enums\RepairExecutionStatus;
use App\Models\Building;
use App\Models\DamageCategory;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Repair;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MaintenanceReportQueryService
{
    /**
     * Eager load common relations for maintenance history and printable views.
     *
     * @param  Builder<Repair>  $query
     * @return Builder<Repair>
     */
    public function withHistoryRelations(Builder $query): Builder
    {
        return $query->with([
            'report.damageCategory',
            'facility.location',
            'facility.building',
            'facility.category',
            'officer.user:id,name',
            'assignment',
            'materials',
        ]);
    }

    /**
     * Apply maintenance report filters to a Repair query.
     *
     * @param  Builder<Repair>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Repair>
     */
    public function applyFilters(Builder $query, array $filters): Builder
    {
        [$startDate, $endDate] = $this->resolvePeriodRange($filters);

        return $query
            ->when($startDate !== null, fn (Builder $q) => $q->where('started_at', '>=', $startDate))
            ->when($endDate !== null, fn (Builder $q) => $q->where('started_at', '<=', $endDate))
            ->when(filled($filters['facility_id'] ?? null), fn (Builder $q) => $q->where('facility_id', $filters['facility_id']))
            ->when(filled($filters['officer_id'] ?? null), fn (Builder $q) => $q->where('officer_id', $filters['officer_id']))
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($this->hasFacilityScopeFilters($filters), function (Builder $q) use ($filters): void {
                $q->whereHas('facility', function (Builder $fq) use ($filters): void {
                    $fq
                        ->when(filled($filters['location_id'] ?? null), fn (Builder $sub) => $sub->where('location_id', $filters['location_id']))
                        ->when(filled($filters['building_id'] ?? null), fn (Builder $sub) => $sub->where('building_id', $filters['building_id']))
                        ->when(filled($filters['facility_category_id'] ?? null), fn (Builder $sub) => $sub->where('facility_category_id', $filters['facility_category_id']));
                });
            })
            ->when(filled($filters['damage_category_id'] ?? null), function (Builder $q) use ($filters): void {
                $q->whereHas('report', fn (Builder $rq) => $rq->where('damage_category_id', $filters['damage_category_id']));
            })
            ->when(filled($filters['search'] ?? null), function (Builder $q) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('technical_action', 'like', $term)
                        ->orWhere('repair_result', 'like', $term)
                        ->orWhereHas('facility', fn (Builder $fq) => $fq->where('name', 'like', $term));
                });
            });
    }

    /**
     * Resolve start and end Carbon dates from explicit dates or named period presets.
     *
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    public function resolvePeriodRange(array $filters): array
    {
        if (filled($filters['start_date'] ?? null) || filled($filters['end_date'] ?? null)) {
            $start = filled($filters['start_date'] ?? null)
                ? Carbon::parse((string) $filters['start_date'])->startOfDay()
                : null;
            $end = filled($filters['end_date'] ?? null)
                ? Carbon::parse((string) $filters['end_date'])->endOfDay()
                : null;

            return [$start, $end];
        }

        $period = $filters['period'] ?? null;
        if (! is_string($period) || $period === '' || $period === 'custom') {
            return [null, null];
        }

        $now = Carbon::now();

        return match ($period) {
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'quarter' => [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [null, null],
        };
    }

    /**
     * Retrieve dropdown options for maintenance report filters.
     *
     * @return array{
     *     locations: Collection<int, Location>,
     *     buildings: Collection<int, Building>,
     *     facilities: Collection<int, Facility>,
     *     facility_categories: Collection<int, FacilityCategory>,
     *     damage_categories: Collection<int, DamageCategory>,
     *     officers: Collection<int, MaintenanceOfficer>,
     *     statuses: array<int, RepairExecutionStatus>
     * }
     */
    public function getFilterOptions(): array
    {
        return [
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'buildings' => Building::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'location_id']),
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name', 'building_id']),
            'facility_categories' => FacilityCategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'damage_categories' => DamageCategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'officers' => MaintenanceOfficer::query()->with('user:id,name')->where('is_active', true)->get(['id', 'user_id', 'employee_code']),
            'statuses' => RepairExecutionStatus::cases(),
        ];
    }

    /**
     * Check whether any facility-level scope filter is active.
     *
     * @param  array<string, mixed>  $filters
     */
    private function hasFacilityScopeFilters(array $filters): bool
    {
        return filled($filters['location_id'] ?? null)
            || filled($filters['building_id'] ?? null)
            || filled($filters['facility_category_id'] ?? null);
    }
}
