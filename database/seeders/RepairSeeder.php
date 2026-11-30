<?php

namespace Database\Seeders;

use App\Enums\FacilityCondition;
use App\Enums\RepairExecutionStatus;
use App\Models\Assignment;
use App\Models\Repair;
use App\Models\Report;
use Illuminate\Database\Seeder;

class RepairSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reports = Report::all()->keyBy('ticket_number');

        $repairs = [
            [
                'ticket_number' => 'MON-2026-0004',
                'started_at' => now()->subDays(1)->subHours(18),
                'ended_at' => null,
                'technical_action' => 'Pembongkaran modul SFP lama pada port 49 core switch dan pembersihan konektor fiber optik.',
                'repair_result' => null,
                'resulting_facility_condition' => FacilityCondition::MajorDamage->value,
                'status' => RepairExecutionStatus::InProgress->value,
            ],
            [
                'ticket_number' => 'MON-2026-0005',
                'started_at' => now()->subDays(4)->subHours(12),
                'ended_at' => now()->subDays(3),
                'technical_action' => 'Penggantian gasket karet flange 2 inci, pengencangan baut union, dan pelapisan ulang seal pipa outlet pompa booster.',
                'repair_result' => 'Kebocoran teratasi sepenuhnya. Tekanan air kembali stabil di 3.2 bar pada seluruh lantai Gedung B.',
                'resulting_facility_condition' => FacilityCondition::Good->value,
                'status' => RepairExecutionStatus::Completed->value,
            ],
            [
                'ticket_number' => 'MON-2026-0006',
                'started_at' => now()->subDays(6),
                'ended_at' => now()->subDays(4),
                'technical_action' => 'Pembongkaran 2 panel plafon akustik rusak, penambahan hanger rod galvanized, dan pemasangan panel baru.',
                'repair_result' => 'Plafon terpasang rata dan kokoh tanpa celah.',
                'resulting_facility_condition' => FacilityCondition::Good->value,
                'status' => RepairExecutionStatus::Completed->value,
            ],
        ];

        foreach ($repairs as $data) {
            $report = $reports[$data['ticket_number']] ?? null;

            if (! $report) {
                continue;
            }

            $assignment = Assignment::where('report_id', $report->id)->first();

            if (! $assignment) {
                continue;
            }

            Repair::updateOrCreate(
                ['assignment_id' => $assignment->id],
                [
                    'report_id' => $report->id,
                    'facility_id' => $report->facility_id,
                    'officer_id' => $assignment->officer_id,
                    'started_at' => $data['started_at'],
                    'ended_at' => $data['ended_at'],
                    'technical_action' => $data['technical_action'],
                    'repair_result' => $data['repair_result'],
                    'resulting_facility_condition' => $data['resulting_facility_condition'],
                    'status' => $data['status'],
                ]
            );
        }
    }
}
