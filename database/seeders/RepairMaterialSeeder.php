<?php

namespace Database\Seeders;

use App\Models\Repair;
use App\Models\RepairMaterial;
use App\Models\Report;
use Illuminate\Database\Seeder;

class RepairMaterialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reports = Report::all()->keyBy('ticket_number');

        $materialsByTicket = [
            'MON-2026-0004' => [
                [
                    'material_name' => 'Modul SFP+ 10G Multimode',
                    'material_type' => 'Komponen Jaringan',
                    'unit' => 'pcs',
                    'quantity' => 1.00,
                    'unit_price' => 450000.00,
                    'subtotal' => 450000.00,
                    'notes' => 'Suku cadang kompatibel switch Cisco/Mikrotik.',
                ],
            ],
            'MON-2026-0005' => [
                [
                    'material_name' => 'Gasket Karet Flange 2 Inci',
                    'material_type' => 'Plumbing',
                    'unit' => 'pcs',
                    'quantity' => 2.00,
                    'unit_price' => 35000.00,
                    'subtotal' => 70000.00,
                    'notes' => 'Tahan tekanan tinggi hingga 10 bar.',
                ],
                [
                    'material_name' => 'Seal Tape PTFE Industrial',
                    'material_type' => 'Consumable',
                    'unit' => 'roll',
                    'quantity' => 3.00,
                    'unit_price' => 15000.00,
                    'subtotal' => 45000.00,
                    'notes' => null,
                ],
            ],
            'MON-2026-0006' => [
                [
                    'material_name' => 'Panel Plafon Akustik 60x120 cm',
                    'material_type' => 'Material Bangunan',
                    'unit' => 'lembar',
                    'quantity' => 2.00,
                    'unit_price' => 125000.00,
                    'subtotal' => 250000.00,
                    'notes' => 'Motif standar ruang rapat rektorat.',
                ],
            ],
        ];

        foreach ($materialsByTicket as $ticketNumber => $materials) {
            $report = $reports[$ticketNumber] ?? null;

            if (! $report) {
                continue;
            }

            $repair = Repair::where('report_id', $report->id)->first();

            if (! $repair) {
                continue;
            }

            foreach ($materials as $materialData) {
                RepairMaterial::updateOrCreate(
                    [
                        'repair_id' => $repair->id,
                        'material_name' => $materialData['material_name'],
                    ],
                    $materialData
                );
            }
        }
    }
}
