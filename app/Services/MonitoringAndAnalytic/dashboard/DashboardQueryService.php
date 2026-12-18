<?php

namespace App\Services\MonitoringAndAnalytic\Dashboard;

use App\Enums\ReportStatus;
use App\Models\Assignment;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardQueryService
{
    /**
     * Retrieve dropdown options for dashboard operational filters.
     *
     * @return array{
     *     locations: Collection<int, Location>,
     *     buildings: Collection<int, Building>,
     *     facilities: Collection<int, Facility>,
     *     officers: Collection<int, MaintenanceOfficer>,
     *     statuses: array<int, ReportStatus>
     * }
     */
    public function getFilterOptions(): array
    {
        return [
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'buildings' => Building::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'location_id']),
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name', 'building_id']),
            'officers' => MaintenanceOfficer::query()->with('user:id,name')->where('is_active', true)->get(['id', 'user_id', 'employee_code']),
            'statuses' => ReportStatus::cases(),
        ];
    }

    /**
     * Apply dashboard filters to a Report query.
     *
     * @param  Builder<Report>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Report>
     */
    public function applyReportFilters(Builder $query, array $filters): Builder
    {
        $this->applyCreatedDateWindow($query, $filters);
        $this->applyReportScopeFilters($query, $filters);

        return $query->when(filled($filters['officer_id'] ?? null), function (Builder $q) use ($filters): void {
            $q->whereIn('id', Assignment::query()
                ->where('officer_id', $filters['officer_id'])
                ->select('report_id'));
        });
    }

    /**
     * Apply dashboard filters to an Assignment query.
     *
     * @param  Builder<Assignment>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Assignment>
     */
    public function applyAssignmentFilters(Builder $query, array $filters): Builder
    {
        $this->applyCreatedDateWindow($query, $filters);

        return $query
            ->when(filled($filters['officer_id'] ?? null), fn (Builder $q) => $q->where('officer_id', $filters['officer_id']))
            ->when($this->hasReportScopeFilters($filters), function (Builder $q) use ($filters): void {
                $q->whereHas('report', fn (Builder $rq) => $this->applyReportScopeFilters($rq, $filters));
            });
    }

    /**
     * Resolve start and end Carbon dates from filters or default month window.
     *
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveDateRange(array $filters, int $months): array
    {
        $endDate = filled($filters['end_date'] ?? null)
            ? Carbon::parse((string) $filters['end_date'])->endOfDay()
            : Carbon::now()->endOfMonth();

        $startDate = filled($filters['start_date'] ?? null)
            ? Carbon::parse((string) $filters['start_date'])->startOfDay()
            : $endDate->copy()->subMonths(max(1, $months) - 1)->startOfMonth();

        return [$startDate, $endDate];
    }

    /**
     * Apply start_date and end_date boundaries against created_at.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyCreatedDateWindow(Builder $query, array $filters): void
    {
        $query
            ->when(filled($filters['start_date'] ?? null), function (Builder $q) use ($filters): void {
                $q->where('created_at', '>=', Carbon::parse((string) $filters['start_date'])->startOfDay());
            })
            ->when(filled($filters['end_date'] ?? null), function (Builder $q) use ($filters): void {
                $q->where('created_at', '<=', Carbon::parse((string) $filters['end_date'])->endOfDay());
            });
    }

    /**
     * Apply location, building, facility, and status filters to a Report query.
     *
     * @param  Builder<Report>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyReportScopeFilters(Builder $query, array $filters): void
    {
        $query
            ->when(filled($filters['location_id'] ?? null), fn (Builder $q) => $q->where('location_id', $filters['location_id']))
            ->when(filled($filters['building_id'] ?? null), fn (Builder $q) => $q->where('building_id', $filters['building_id']))
            ->when(filled($filters['facility_id'] ?? null), fn (Builder $q) => $q->where('facility_id', $filters['facility_id']))
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']));
    }

    /**
     * Check whether any report-level scope filter is active.
     *
     * @param  array<string, mixed>  $filters
     */
    private function hasReportScopeFilters(array $filters): bool
    {
        return filled($filters['location_id'] ?? null)
            || filled($filters['building_id'] ?? null)
            || filled($filters['facility_id'] ?? null)
            || filled($filters['status'] ?? null);
    }
}
