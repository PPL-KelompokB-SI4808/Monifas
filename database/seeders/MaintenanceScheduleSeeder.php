<?php

namespace Database\Seeders;

use App\Enums\ScheduleInterval;
use App\Models\Facility;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;

class MaintenanceScheduleSeeder extends Seeder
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

        $facilities = Facility::all()->keyBy('code');
        $today = now()->startOfDay();

        $schedules = [
            [
                'facility_code' => 'FAC-HVAC-001',
                'title' => 'Pembersihan Filter & Cek Freon AC R. A-101',
                'description' => 'Jadwal pemeliharaan preventif rutin bulanan untuk unit AC split ruang kuliah.',
                'interval_type' => ScheduleInterval::Monthly,
                'start_date' => $today->copy()->subMonths(2),
                'next_due_date' => $today->copy()->addDays(10),
                'last_completed_at' => $today->copy()->subDays(20),
                'is_active' => true,
            ],
            [
                'facility_code' => 'FAC-ELEC-001',
                'title' => 'Inspeksi Thermography Panel MDP Rektorat',
                'description' => 'Pemeriksaan suhu terminal MCB, kekencangan busbar, dan fungsi ELCB.',
                'interval_type' => ScheduleInterval::Quarterly,
                'start_date' => $today->copy()->subMonths(3),
                'next_due_date' => $today->copy()->addDays(5),
                'last_completed_at' => $today->copy()->subMonths(3),
                'is_active' => true,
            ],
            [
                'facility_code' => 'FAC-SEC-001',
                'title' => 'Kalibrasi & Pembersihan Lensa CCTV Lab Komputer',
                'description' => 'Pembersihan kubah kamera, pengecekan kapasitas NVR, dan sinkronisasi waktu.',
                'interval_type' => ScheduleInterval::Monthly,
                'start_date' => $today->copy()->subMonth(),
                'next_due_date' => $today->copy()->addDays(14),
                'last_completed_at' => $today->copy()->subDays(16),
                'is_active' => true,
            ],
        ];

        foreach ($schedules as $data) {
            $facility = $facilities[$data['facility_code']] ?? null;

            if (! $facility) {
                continue;
            }

            MaintenanceSchedule::updateOrCreate(
                [
                    'facility_id' => $facility->id,
                    'title' => $data['title'],
                ],
                [
                    'created_by' => $supervisor->id,
                    'description' => $data['description'],
                    'interval_type' => $data['interval_type'],
                    'interval_days' => $data['interval_type']->days(),
                    'start_date' => $data['start_date']->toDateString(),
                    'end_date' => null,
                    'next_due_date' => $data['next_due_date']->toDateString(),
                    'last_completed_at' => $data['last_completed_at'],
                    'is_active' => $data['is_active'],
                ]
            );
        }
    }
}
