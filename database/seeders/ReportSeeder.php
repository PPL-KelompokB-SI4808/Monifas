<?php

namespace Database\Seeders;

use App\Enums\PriorityLevel;
use App\Enums\ReportStatus;
use App\Models\DamageCategory;
use App\Models\Facility;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reporter1 = User::where('email', 'user@monifas.id')->first();
        $reporter2 = User::where('email', 'user2@monifas.id')->first();
        $supervisor = User::where('email', 'supervisor@monifas.id')->first();

        $facilities = Facility::all()->keyBy('code');
        $damageCategories = DamageCategory::pluck('id', 'code');
        $priorities = ReportPriority::pluck('id', 'level');

        $now = now();

        $reports = [
            [
                'ticket_number' => 'MON-2026-0001',
                'reporter_id' => null,
                'reporter_name' => 'Rizky Pratama (Tamu)',
                'reporter_phone' => '081398765432',
                'facility_code' => 'FAC-HVAC-001',
                'damage_code' => 'DC-RUSAK-RINGAN',
                'priority_level' => PriorityLevel::Low->value,
                'title' => 'AC Ruang A-101 kurang dingin dan meneteskan air',
                'description' => 'Unit AC di sisi depan kelas meneteskan air kondensasi dan suhu ruangan tidak turun di bawah 26 derajat.',
                'status' => ReportStatus::Pending->value,
                'verified_by' => null,
                'verified_at' => null,
                'rejection_reason' => null,
                'completed_at' => null,
            ],
            [
                'ticket_number' => 'MON-2026-0002',
                'reporter_id' => $reporter1?->id,
                'reporter_name' => null,
                'reporter_phone' => null,
                'facility_code' => 'FAC-FUR-001',
                'damage_code' => 'DC-MATI-TOTAL',
                'priority_level' => PriorityLevel::Medium->value,
                'title' => 'Proyektor Ruang A-202 mati total saat dinyalakan',
                'description' => 'Lampu indikator proyektor tidak menyala sama sekali meskipun kabel daya sudah terpasang ke stop kontak.',
                'status' => ReportStatus::Verified->value,
                'verified_by' => $supervisor?->id,
                'verified_at' => $now->copy()->subDays(1),
                'rejection_reason' => null,
                'completed_at' => null,
            ],
            [
                'ticket_number' => 'MON-2026-0003',
                'reporter_id' => ($reporter2 ?? $reporter1)?->id,
                'reporter_name' => null,
                'reporter_phone' => null,
                'facility_code' => 'FAC-ELEC-001',
                'damage_code' => 'DC-KORSLETING',
                'priority_level' => PriorityLevel::Emergency->value,
                'title' => 'Bau terbakar ringan pada panel MDP Lobi Rektorat',
                'description' => 'Terdengar bunyi dengung tidak normal dan tercium bau kabel panas dari panel distribusi utama.',
                'status' => ReportStatus::Assigned->value,
                'verified_by' => $supervisor?->id,
                'verified_at' => $now->copy()->subHours(6),
                'rejection_reason' => null,
                'completed_at' => null,
            ],
            [
                'ticket_number' => 'MON-2026-0004',
                'reporter_id' => ($reporter2 ?? $reporter1)?->id,
                'reporter_name' => null,
                'reporter_phone' => null,
                'facility_code' => 'FAC-NET-001',
                'damage_code' => 'DC-RUSAK-BERAT',
                'priority_level' => PriorityLevel::High->value,
                'title' => 'Port uplink Core Switch Lab Jaringan terputus',
                'description' => 'Koneksi jaringan ke 20 unit komputer praktikum terputus karena port SFP pada core switch mengalami kegagalan.',
                'status' => ReportStatus::InProgress->value,
                'verified_by' => $supervisor?->id,
                'verified_at' => $now->copy()->subDays(2),
                'rejection_reason' => null,
                'completed_at' => null,
            ],
            [
                'ticket_number' => 'MON-2026-0005',
                'reporter_id' => $reporter1?->id,
                'reporter_name' => null,
                'reporter_phone' => null,
                'facility_code' => 'FAC-PLM-001',
                'damage_code' => 'DC-BOCOR',
                'priority_level' => PriorityLevel::High->value,
                'title' => 'Kebocoran sambungan pipa pompa booster Gedung B',
                'description' => 'Air merembes cukup deras pada sambungan flange outlet pompa booster sehingga tekanan air ke lantai atas menurun.',
                'status' => ReportStatus::Completed->value,
                'verified_by' => $supervisor?->id,
                'verified_at' => $now->copy()->subDays(5),
                'rejection_reason' => null,
                'completed_at' => $now->copy()->subDays(3),
            ],
            [
                'ticket_number' => 'MON-2026-0006',
                'reporter_id' => ($reporter2 ?? $reporter1)?->id,
                'reporter_name' => null,
                'reporter_phone' => null,
                'facility_code' => 'FAC-STR-001',
                'damage_code' => 'DC-RETAK',
                'priority_level' => PriorityLevel::Medium->value,
                'title' => 'Dua panel plafon Ruang Rapat Senat melendut',
                'description' => 'Panel plafon akustik di sisi barat ruang rapat tampak melendut dan perlu penggantian rangka.',
                'status' => ReportStatus::Completed->value,
                'verified_by' => $supervisor?->id,
                'verified_at' => $now->copy()->subDays(7),
                'rejection_reason' => null,
                'completed_at' => $now->copy()->subDays(4),
            ],
            [
                'ticket_number' => 'MON-2026-0007',
                'reporter_id' => $reporter1?->id,
                'reporter_name' => null,
                'reporter_phone' => null,
                'facility_code' => 'FAC-SEC-001',
                'damage_code' => 'DC-KOTOR',
                'priority_level' => PriorityLevel::Low->value,
                'title' => 'Lensa CCTV Lab Komputer buram',
                'description' => 'Tampilan rekaman kamera tampak sedikit buram saat malam hari.',
                'status' => ReportStatus::Rejected->value,
                'verified_by' => $supervisor?->id,
                'verified_at' => $now->copy()->subDays(3),
                'rejection_reason' => 'Laporan duplikat dengan jadwal pemeliharaan preventif rutin bulanan.',
                'completed_at' => null,
            ],
        ];

        foreach ($reports as $data) {
            $facility = $facilities[$data['facility_code']] ?? null;
            $damageCategoryId = $damageCategories[$data['damage_code']] ?? null;
            $priorityId = $priorities[$data['priority_level']] ?? null;

            if (! $facility || ! $damageCategoryId || ! $priorityId) {
                continue;
            }

            Report::updateOrCreate(
                ['ticket_number' => $data['ticket_number']],
                [
                    'reporter_id' => $data['reporter_id'],
                    'reporter_name' => $data['reporter_name'],
                    'reporter_phone' => $data['reporter_phone'],
                    'location_id' => $facility->location_id,
                    'building_id' => $facility->building_id,
                    'room_id' => $facility->room_id,
                    'facility_id' => $facility->id,
                    'damage_category_id' => $damageCategoryId,
                    'priority_id' => $priorityId,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'status' => $data['status'],
                    'verified_by' => $data['verified_by'],
                    'verified_at' => $data['verified_at'],
                    'rejection_reason' => $data['rejection_reason'],
                    'completed_at' => $data['completed_at'],
                ]
            );
        }
    }
}
