<?php

namespace Database\Seeders;

use App\Enums\OfficerAvailability;
use App\Models\AreaZone;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaintenanceOfficerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = FacilityCategory::pluck('id', 'code');
        $locations = Location::pluck('id', 'code');
        $zones = AreaZone::pluck('id', 'code');

        $officers = [
            [
                'email' => 'technician@monifas.id',
                'employee_code' => 'TECH-001',
                'specialization_notes' => 'Spesialis sistem kelistrikan gedung, panel distribusi, dan HVAC.',
                'availability_status' => OfficerAvailability::Available->value,
                'max_active_tasks' => 5,
                'is_active' => true,
                'skills' => ['FC-LISTRIK', 'FC-HVAC'],
                'zones' => [
                    ['location' => 'LOC-KMP-A', 'zone' => 'ZONE-UTARA'],
                    ['location' => 'LOC-KMP-A', 'zone' => 'ZONE-SELATAN'],
                    ['location' => 'LOC-KMP-A-GDA', 'zone' => 'ZONE-UTARA'],
                ],
            ],
            [
                'email' => 'technician2@monifas.id',
                'employee_code' => 'TECH-002',
                'specialization_notes' => 'Spesialis jaringan komputer, CCTV, dan peralatan multimedia ruang kelas.',
                'availability_status' => OfficerAvailability::Busy->value,
                'max_active_tasks' => 4,
                'is_active' => true,
                'skills' => ['FC-JARINGAN', 'FC-KEAMANAN', 'FC-FURNITUR'],
                'zones' => [
                    ['location' => 'LOC-KMP-A-LAB', 'zone' => 'ZONE-LAB'],
                    ['location' => 'LOC-KMP-A', 'zone' => 'ZONE-SELATAN'],
                ],
            ],
            [
                'email' => 'technician3@monifas.id',
                'employee_code' => 'TECH-003',
                'specialization_notes' => 'Spesialis plumbing, sanitasi, pompa air, dan perbaikan struktur bangunan.',
                'availability_status' => OfficerAvailability::Available->value,
                'max_active_tasks' => 5,
                'is_active' => true,
                'skills' => ['FC-PLUMBING', 'FC-STRUKTUR'],
                'zones' => [
                    ['location' => 'LOC-KMP-B', 'zone' => 'ZONE-TIMUR'],
                    ['location' => 'LOC-KMP-B-GDA', 'zone' => 'ZONE-TIMUR'],
                ],
            ],
        ];

        foreach ($officers as $data) {
            $user = User::where('email', $data['email'])->first();

            if (! $user) {
                continue;
            }

            $officer = MaintenanceOfficer::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_code' => $data['employee_code'],
                    'specialization_notes' => $data['specialization_notes'],
                    'availability_status' => $data['availability_status'],
                    'max_active_tasks' => $data['max_active_tasks'],
                    'is_active' => $data['is_active'],
                ]
            );

            $skillIds = collect($data['skills'])
                ->map(fn (string $code) => $categories[$code] ?? null)
                ->filter()
                ->values()
                ->all();

            if ($skillIds !== []) {
                $officer->skills()->syncWithoutDetaching($skillIds);
            }

            foreach ($data['zones'] as $zonePair) {
                $locationId = $locations[$zonePair['location']] ?? null;
                $areaZoneId = $zones[$zonePair['zone']] ?? null;

                if (! $locationId) {
                    continue;
                }

                DB::table('maintenance_officer_zones')->updateOrInsert(
                    [
                        'maintenance_officer_id' => $officer->id,
                        'location_id' => $locationId,
                        'area_zone_id' => $areaZoneId,
                    ],
                    [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
