<?php

namespace Database\Seeders;

use App\Models\Repair;
use App\Models\RepairCost;
use App\Models\User;
use Illuminate\Database\Seeder;

class RepairCostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $supervisor = User::where('email', 'supervisor@monifas.id')->first()
            ?? User::where('email', 'admin@monifas.id')->first();

        if (! $supervisor) {
            return;
        }

        $repairs = Repair::with(['report', 'materials'])->get();

        foreach ($repairs as $repair) {
            $materialCost = (float) $repair->materials->sum('subtotal_cost');
            $ticket = $repair->report?->ticket_number;

            [$vendorCost, $operationalCost, $vendorName, $invoiceRef, $notes] = match ($ticket) {
                'MON-2026-0005' => [150000.00, 50000.00, 'CV Tirta Teknik Mandiri', 'INV-2026-005', 'Jasa kalibrasi tekanan pompa booster dan seal flange.'],
                'MON-2026-0006' => [200000.00, 35000.00, 'Mitra Interior Kampus', 'INV-2026-006', 'Pemasangan ulang rangka hollow dan finishing plafon.'],
                default => [0.00, 25000.00, null, null, 'Biaya operasional penanganan internal teknisi.'],
            };

            $totalCost = $materialCost + $vendorCost + $operationalCost;

            RepairCost::updateOrCreate(
                ['repair_id' => $repair->id],
                [
                    'material_cost' => $materialCost,
                    'vendor_service_cost' => $vendorCost,
                    'operational_cost' => $operationalCost,
                    'total_cost' => $totalCost,
                    'vendor_name' => $vendorName,
                    'invoice_reference' => $invoiceRef,
                    'notes' => $notes,
                    'recorded_by' => $supervisor->id,
                ]
            );
        }
    }
}
