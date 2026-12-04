<?php

namespace App\Services\Repair\costs;

use App\Models\Repair;
use App\Models\RepairCost;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RepairCostService
{
    /**
     * Memastikan laporan belum ditutup.
     */
    private function ensureReportIsOpen(Repair $repair): void
    {
        if (! $repair->report_id) {
            return;
        }

        $status = DB::table('reports')
            ->where('id', $repair->report_id)
            ->value('status');

        if (in_array($status, ['completed', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'repair_id' => 'Biaya tidak dapat diubah karena laporan sudah ditutup.',
            ]);
        }
    }

    /**
     * Mengambil biaya berdasarkan repair.
     */
    public function getByRepair(Repair $repair): ?RepairCost
    {
        return $repair->cost()->first();
    }

    /**
     * Menyimpan biaya perbaikan.
     */
    public function store(array $data): RepairCost
    {
        return DB::transaction(function () use ($data) {
            $repair = Repair::findOrFail($data['repair_id']);

            $this->ensureReportIsOpen($repair);

            $materialCost = (float) $repair->materials()->sum('subtotal');
            $vendorServiceCost = (float) ($data['vendor_service_cost'] ?? 0);
            $operationalCost = (float) ($data['operational_cost'] ?? 0);

            return $repair->cost()->updateOrCreate(
                ['repair_id' => $repair->id],
                [
                    'material_cost' => $materialCost,
                    'vendor_service_cost' => $vendorServiceCost,
                    'operational_cost' => $operationalCost,
                    'total_cost' => $this->calculateTotal(
                        $materialCost,
                        $vendorServiceCost,
                        $operationalCost
                    ),
                    'vendor_name' => $data['vendor_name'] ?? null,
                    'invoice_reference' => $data['invoice_reference'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'recorded_by' => $data['recorded_by'],
                ]
            );
        });
    }

    /**
     * Memperbarui biaya perbaikan.
     */
    public function update(
        RepairCost $repairCost,
        array $data
    ): RepairCost {
        return DB::transaction(function () use ($repairCost, $data) {
            $repairCost->loadMissing('repair');

            $this->ensureReportIsOpen($repairCost->repair);

            $materialCost = (float) $repairCost->repair
                ->materials()
                ->sum('subtotal');

            $vendorServiceCost = (float) (
                $data['vendor_service_cost'] ?? 0
            );

            $operationalCost = (float) (
                $data['operational_cost'] ?? 0
            );

            $repairCost->update([
                'material_cost' => $materialCost,
                'vendor_service_cost' => $vendorServiceCost,
                'operational_cost' => $operationalCost,
                'total_cost' => $this->calculateTotal(
                    $materialCost,
                    $vendorServiceCost,
                    $operationalCost
                ),
                'vendor_name' => $data['vendor_name'] ?? null,
                'invoice_reference' => $data['invoice_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            return $repairCost->refresh();
        });
    }

    /**
     * Menghapus biaya perbaikan.
     */
    public function delete(RepairCost $repairCost): bool
    {
        return DB::transaction(function () use ($repairCost) {
            $repairCost->loadMissing('repair');

            $this->ensureReportIsOpen($repairCost->repair);

            return (bool) $repairCost->delete();
        });
    }

    /**
     * Menghitung total biaya.
     */
    public function calculateTotal(
        float $materialCost,
        float $vendorServiceCost,
        float $operationalCost
    ): float {
        return round(
            $materialCost + $vendorServiceCost + $operationalCost,
            2
        );
    }

    /**
     * Mengambil rekapitulasi seluruh biaya.
     */
    public function getRecap(): Collection
    {
        return RepairCost::with([
            'repair.facility',
            'repair.officer',
            'recorder',
        ])->latest()->get();
    }

    /**
     * Rekapitulasi biaya berdasarkan gedung.
     */
    public function getRecapByBuilding()
    {
        return DB::table('repair_costs')
            ->join('repairs', 'repair_costs.repair_id', '=', 'repairs.id')
            ->join('reports', 'repairs.report_id', '=', 'reports.id')
            ->join('buildings', 'reports.building_id', '=', 'buildings.id')
            ->select(
                'buildings.id as building_id',
                'buildings.name as building_name',
                DB::raw('SUM(repair_costs.material_cost) as material_cost'),
                DB::raw('SUM(repair_costs.vendor_service_cost) as vendor_service_cost'),
                DB::raw('SUM(repair_costs.operational_cost) as operational_cost'),
                DB::raw('SUM(repair_costs.total_cost) as total_cost')
            )
            ->groupBy('buildings.id', 'buildings.name')
            ->orderBy('buildings.name')
            ->get();
    }

    /**
     * Rekapitulasi berdasarkan jenis komponen biaya.
     */
    public function getRecapByComponent(): array
    {
        return [
            'material' => (float) RepairCost::sum('material_cost'),
            'vendor_service' => (float) RepairCost::sum('vendor_service_cost'),
            'operational' => (float) RepairCost::sum('operational_cost'),
        ];
    }

    /**
     * Menghitung total seluruh biaya.
     */
    public function calculateGrandTotal(): float
    {
        return (float) RepairCost::sum('total_cost');
    }
}
