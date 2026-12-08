<?php

namespace Database\Seeders;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;

class AssignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $supervisor = User::where('email', 'supervisor@monifas.id')->first();
        $officers = MaintenanceOfficer::all()->keyBy('employee_code');
        $reports = Report::all()->keyBy('ticket_number');

        if (! $supervisor) {
            return;
        }

        $now = now();

        $assignments = [
            [
                'ticket_number' => 'MON-2026-0003', // Emergency (1h response, 4h resolution; verified -6h)
                'officer_code' => 'TECH-001',
                'status' => AssignmentStatus::Assigned->value,
                'sla_response_due_at' => $now->copy()->subHours(5),
                'sla_resolution_due_at' => $now->copy()->subHours(2),
                'accepted_at' => null,
                'started_at' => null,
                'completed_at' => null,
                'instruction_notes' => 'Segera periksa suhu terminal MCB dan kekencangan baut busbar panel MDP.',
            ],
            [
                'ticket_number' => 'MON-2026-0004', // High (4h response, 24h resolution; verified -48h)
                'officer_code' => 'TECH-002',
                'status' => AssignmentStatus::InProgress->value,
                'sla_response_due_at' => $now->copy()->subDays(1)->subHours(20),
                'sla_resolution_due_at' => $now->copy()->subDays(1),
                'accepted_at' => $now->copy()->subDays(2)->addMinutes(30),
                'started_at' => $now->copy()->subDays(1)->subHours(18),
                'completed_at' => null,
                'instruction_notes' => 'Ganti modul SFP transceiver yang bermasalah dan uji konektivitas seluruh workstation.',
            ],
            [
                'ticket_number' => 'MON-2026-0005', // High (4h response, 24h resolution; verified -5d, completed -4d12h -> on time)
                'officer_code' => 'TECH-003',
                'status' => AssignmentStatus::Completed->value,
                'sla_response_due_at' => $now->copy()->subDays(4)->subHours(20),
                'sla_resolution_due_at' => $now->copy()->subDays(4),
                'accepted_at' => $now->copy()->subDays(5)->addMinutes(45),
                'started_at' => $now->copy()->subDays(4)->subHours(18),
                'completed_at' => $now->copy()->subDays(4)->subHours(4),
                'instruction_notes' => 'Matikan pompa sementara, ganti gasket flange dan seal tape, lalu uji tekanan.',
            ],
            [
                'ticket_number' => 'MON-2026-0006', // Medium (12h response, 48h resolution; verified -7d, completed -5d12h -> on time)
                'officer_code' => 'TECH-003',
                'status' => AssignmentStatus::Completed->value,
                'sla_response_due_at' => $now->copy()->subDays(6)->subHours(12),
                'sla_resolution_due_at' => $now->copy()->subDays(5),
                'accepted_at' => $now->copy()->subDays(7)->addHours(2),
                'started_at' => $now->copy()->subDays(6)->subHours(12),
                'completed_at' => $now->copy()->subDays(5)->subHours(12),
                'instruction_notes' => 'Ganti 2 lembar panel gypsum akustik dan perkuat gantungan rangka hollow.',
            ],
        ];

        foreach ($assignments as $data) {
            $report = $reports[$data['ticket_number']] ?? null;
            $officer = $officers[$data['officer_code']] ?? null;

            if (! $report || ! $officer) {
                continue;
            }

            Assignment::updateOrCreate(
                [
                    'report_id' => $report->id,
                    'officer_id' => $officer->id,
                ],
                [
                    'assigned_by' => $supervisor->id,
                    'status' => $data['status'],
                    'sla_response_due_at' => $data['sla_response_due_at'],
                    'sla_resolution_due_at' => $data['sla_resolution_due_at'],
                    'accepted_at' => $data['accepted_at'],
                    'started_at' => $data['started_at'],
                    'completed_at' => $data['completed_at'],
                    'instruction_notes' => $data['instruction_notes'],
                ]
            );
        }
    }
}
