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
use App\Models\RepairMaterial;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceReportService
{
    public function __construct(
        protected MaintenanceReportQueryService $queryService = new MaintenanceReportQueryService,
        protected MaintenanceReportCsvExporter $csvExporter = new MaintenanceReportCsvExporter,
    ) {}

    /**
     * Aggregate all maintenance report data for the index view.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getReportData(array $filters = [], int $perPage = 15): array
    {
        return [
            'history' => $this->getMaintenanceHistory($filters, $perPage),
            'summary' => $this->getSummaryMetrics($filters),
            'damage_frequency' => $this->getDamageFrequency($filters),
            'cost_analysis' => $this->getCostAndMaterialAnalysis($filters),
            'preventive_vs_reactive' => $this->getPreventiveVsReactive($filters),
        ];
    }

    /**
     * Retrieve paginated maintenance & repair history.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Repair>
     */
    public function getMaintenanceHistory(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->queryService
            ->withHistoryRelations($this->queryService->applyFilters(Repair::query(), $filters))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Aggregate high-level summary metrics for filtered repairs.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     total_repairs: int,
     *     completed_repairs: int,
     *     in_progress_repairs: int,
     *     total_cost: float,
     *     avg_duration_hours: float
     * }
     */
    public function getSummaryMetrics(array $filters = []): array
    {
        $repairs = $this->queryService->applyFilters(Repair::query(), $filters)
            ->with('materials')
            ->get(['id', 'status', 'started_at', 'ended_at']);

        $totalCost = (float) $repairs->sum(fn (Repair $repair): float => $repair->materialTotalCost());
        $durations = $repairs
            ->map(fn (Repair $repair): ?float => $repair->durationHours())
            ->filter(fn (?float $hours): bool => $hours !== null);

        return [
            'total_repairs' => $repairs->count(),
            'completed_repairs' => $repairs->where('status', RepairExecutionStatus::Completed)->count(),
            'in_progress_repairs' => $repairs->where('status', RepairExecutionStatus::InProgress)->count(),
            'total_cost' => round($totalCost, 2),
            'avg_duration_hours' => $durations->isNotEmpty() ? round((float) $durations->avg(), 1) : 0.0,
        ];
    }

    /**
     * Analyze damage/repair frequency per facility and per facility category.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     by_facility: array<int, array{
     *         facility_id: int,
     *         facility_name: string,
     *         building_name: string,
     *         category_name: string,
     *         repair_count: int,
     *         total_cost: float
     *     }>,
     *     by_category: array<int, array{
     *         category_id: int,
     *         category_name: string,
     *         repair_count: int,
     *         percentage: float
     *     }>
     * }
     */
    public function getDamageFrequency(array $filters = []): array
    {
        $repairs = $this->queryService->applyFilters(Repair::query(), $filters)
            ->with(['facility.building', 'facility.category', 'materials'])
            ->get(['id', 'facility_id']);

        return [
            'by_facility' => $this->groupFrequencyByFacility($repairs),
            'by_category' => $this->groupFrequencyByCategory($repairs),
        ];
    }

    /**
     * Analyze repair material costs and consumption breakdown.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     total_cost: float,
     *     total_material_items: int,
     *     total_quantity: float,
     *     by_material_type: array<int, array{
     *         material_type: string,
     *         item_count: int,
     *         total_quantity: float,
     *         total_cost: float
     *     }>,
     *     top_materials: array<int, array{
     *         material_name: string,
     *         material_type: string,
     *         unit: string,
     *         total_quantity: float,
     *         total_cost: float
     *     }>
     * }
     */
    public function getCostAndMaterialAnalysis(array $filters = []): array
    {
        $repairIds = $this->queryService->applyFilters(Repair::query(), $filters)->pluck('id');

        if ($repairIds->isEmpty()) {
            return [
                'total_cost' => 0.0,
                'total_material_items' => 0,
                'total_quantity' => 0.0,
                'by_material_type' => [],
                'top_materials' => [],
            ];
        }

        $materials = RepairMaterial::query()
            ->whereIn('repair_id', $repairIds)
            ->get(['material_name', 'material_type', 'unit', 'quantity', 'subtotal']);

        return [
            'total_cost' => round((float) $materials->sum('subtotal'), 2),
            'total_material_items' => $materials->count(),
            'total_quantity' => round((float) $materials->sum('quantity'), 2),
            'by_material_type' => $this->groupMaterialsByType($materials),
            'top_materials' => $this->summarizeTopMaterials($materials),
        ];
    }

    /**
     * Compare preventive maintenance vs reactive/emergency repairs.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     total: int,
     *     preventive: array{count: int, percentage: float, total_cost: float},
     *     reactive: array{count: int, percentage: float, total_cost: float}
     * }
     */
    public function getPreventiveVsReactive(array $filters = []): array
    {
        $repairs = $this->queryService->applyFilters(Repair::query(), $filters)
            ->with(['assignment:id,maintenance_schedule_id', 'materials:id,repair_id,subtotal'])
            ->get(['id', 'assignment_id', 'report_id']);

        [$preventive, $reactive] = $repairs->partition(fn (Repair $repair): bool => $repair->isPreventive());
        $total = $repairs->count();

        return [
            'total' => $total,
            'preventive' => $this->buildRepairSplitSummary($preventive, $total),
            'reactive' => $this->buildRepairSplitSummary($reactive, $total),
        ];
    }

    /**
     * Stream a UTF-8 BOM CSV export (Excel-compatible) of filtered maintenance & repair history.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters = []): StreamedResponse
    {
        $repairs = $this->queryService
            ->withHistoryRelations($this->queryService->applyFilters(Repair::query(), $filters))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();

        return $this->csvExporter->export($repairs);
    }

    /**
     * Gather unpaginated data for print / PDF export view.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getPrintableData(array $filters = []): array
    {
        $records = $this->queryService
            ->withHistoryRelations($this->queryService->applyFilters(Repair::query(), $filters))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();

        return [
            'records' => $records,
            'summary' => $this->getSummaryMetrics($filters),
            'damage_frequency' => $this->getDamageFrequency($filters),
            'cost_analysis' => $this->getCostAndMaterialAnalysis($filters),
            'preventive_vs_reactive' => $this->getPreventiveVsReactive($filters),
            'generated_at' => Carbon::now(),
        ];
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
        return $this->queryService->getFilterOptions();
    }

    /**
     * Group repair frequency and costs by facility (top 10).
     *
     * @param  Collection<int, Repair>  $repairs
     * @return array<int, array{
     *     facility_id: int,
     *     facility_name: string,
     *     building_name: string,
     *     category_name: string,
     *     repair_count: int,
     *     total_cost: float
     * }>
     */
    private function groupFrequencyByFacility(Collection $repairs): array
    {
        return $repairs
            ->groupBy('facility_id')
            ->map(function (Collection $group, int|string $facilityId): array {
                /** @var Repair|null $sample */
                $sample = $group->first();
                $facility = $sample?->facility;
                $id = (int) $facilityId;

                return [
                    'facility_id' => $id,
                    'facility_name' => $facility->name ?? 'Fasilitas #'.$id,
                    'building_name' => $facility?->building->name ?? '-',
                    'category_name' => $facility?->category->name ?? '-',
                    'repair_count' => $group->count(),
                    'total_cost' => round((float) $group->sum(fn (Repair $r): float => $r->materialTotalCost()), 2),
                ];
            })
            ->sortByDesc('repair_count')
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * Group repair frequency and share percentage by facility category.
     *
     * @param  Collection<int, Repair>  $repairs
     * @return array<int, array{
     *     category_id: int,
     *     category_name: string,
     *     repair_count: int,
     *     percentage: float
     * }>
     */
    private function groupFrequencyByCategory(Collection $repairs): array
    {
        $total = $repairs->count();

        return $repairs
            ->groupBy(fn (Repair $repair): int => (int) ($repair->facility->facility_category_id ?? 0))
            ->map(function (Collection $group, int|string $categoryId) use ($total): array {
                /** @var Repair|null $sample */
                $sample = $group->first();
                $count = $group->count();

                return [
                    'category_id' => (int) $categoryId,
                    'category_name' => $sample?->facility?->category->name ?? 'Tanpa Kategori',
                    'repair_count' => $count,
                    'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('repair_count')
            ->values()
            ->all();
    }

    /**
     * Group materials by their material type.
     *
     * @param  Collection<int, RepairMaterial>  $materials
     * @return array<int, array{
     *     material_type: string,
     *     item_count: int,
     *     total_quantity: float,
     *     total_cost: float
     * }>
     */
    private function groupMaterialsByType(Collection $materials): array
    {
        return $materials
            ->groupBy('material_type')
            ->map(fn (Collection $group, string $type): array => [
                'material_type' => $type !== '' ? $type : 'Lainnya',
                'item_count' => $group->count(),
                'total_quantity' => round((float) $group->sum('quantity'), 2),
                'total_cost' => round((float) $group->sum('subtotal'), 2),
            ])
            ->sortByDesc('total_cost')
            ->values()
            ->all();
    }

    /**
     * Summarize the top 10 most costly material items.
     *
     * @param  Collection<int, RepairMaterial>  $materials
     * @return array<int, array{
     *     material_name: string,
     *     material_type: string,
     *     unit: string,
     *     total_quantity: float,
     *     total_cost: float
     * }>
     */
    private function summarizeTopMaterials(Collection $materials): array
    {
        return $materials
            ->groupBy(fn (RepairMaterial $material): string => $material->material_name.'|'.$material->unit)
            ->map(function (Collection $group): array {
                /** @var RepairMaterial|null $first */
                $first = $group->first();

                return [
                    'material_name' => $first->material_name ?? '-',
                    'material_type' => $first->material_type ?? '-',
                    'unit' => $first->unit ?? '-',
                    'total_quantity' => round((float) $group->sum('quantity'), 2),
                    'total_cost' => round((float) $group->sum('subtotal'), 2),
                ];
            })
            ->sortByDesc('total_cost')
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * Build a summary bucket for preventive vs reactive repair counts and costs.
     *
     * @param  Collection<int, Repair>  $subset
     * @return array{count: int, percentage: float, total_cost: float}
     */
    private function buildRepairSplitSummary(Collection $subset, int $total): array
    {
        $count = $subset->count();
        $cost = (float) $subset->sum(fn (Repair $repair): float => $repair->materialTotalCost());

        return [
            'count' => $count,
            'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            'total_cost' => round($cost, 2),
        ];
    }
}
