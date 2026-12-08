<?php

namespace Database\Seeders;

use App\Enums\FacilityCondition;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Room;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $buildings = Building::all()->keyBy('code');
        $rooms = Room::pluck('id', 'code');
        $categories = FacilityCategory::pluck('id', 'code');

        $facilities = [
            [
                'code' => 'FAC-HVAC-001',
                'name' => 'AC Split Daikin 2 PK - R. A-101',
                'building_code' => 'BLD-KULIAH-A',
                'room_code' => 'RM-GKA-101',
                'category_code' => 'FC-HVAC',
                'specifications' => 'Daikin Inverter 2 PK, R32, terpasang tahun 2024.',
                'condition' => FacilityCondition::MinorDamage->value,
                'is_active' => true,
            ],
            [
                'code' => 'FAC-ELEC-001',
                'name' => 'Panel Listrik Utama MDP - Rektorat',
                'building_code' => 'BLD-REKTORAT',
                'room_code' => 'RM-REK-101',
                'category_code' => 'FC-LISTRIK',
                'specifications' => 'Panel distribusi 3 phase 100A dengan proteksi MCB & ELCB.',
                'condition' => FacilityCondition::MajorDamage->value,
                'is_active' => true,
            ],
            [
                'code' => 'FAC-NET-001',
                'name' => 'Core Switch & Rack Server Lab Jaringan',
                'building_code' => 'BLD-LAB-TERPADU',
                'room_code' => 'RM-LAB-201',
                'category_code' => 'FC-JARINGAN',
                'specifications' => 'Managed Switch 48-port Gigabit + UPS 3000VA.',
                'condition' => FacilityCondition::MajorDamage->value,
                'is_active' => true,
            ],
            [
                'code' => 'FAC-FUR-001',
                'name' => 'Proyektor Epson EB-X500 - R. A-202',
                'building_code' => 'BLD-KULIAH-A',
                'room_code' => 'RM-GKA-202',
                'category_code' => 'FC-FURNITUR',
                'specifications' => '3600 Lumens XGA, koneksi HDMI & VGA.',
                'condition' => FacilityCondition::OutOfOrder->value,
                'is_active' => true,
            ],
            [
                'code' => 'FAC-PLM-001',
                'name' => 'Pompa Booster Air Bersih - Gedung B',
                'building_code' => 'BLD-KULIAH-B',
                'room_code' => null,
                'category_code' => 'FC-PLUMBING',
                'specifications' => 'Pompa sentrifugal 1.5 HP otomatis dengan pressure tank.',
                'condition' => FacilityCondition::Good->value,
                'is_active' => true,
            ],
            [
                'code' => 'FAC-STR-001',
                'name' => 'Plafon Akustik Ruang Rapat Senat',
                'building_code' => 'BLD-REKTORAT',
                'room_code' => 'RM-REK-201',
                'category_code' => 'FC-STRUKTUR',
                'specifications' => 'Gypsum board akustik rangka hollow galvanis.',
                'condition' => FacilityCondition::Good->value,
                'is_active' => true,
            ],
            [
                'code' => 'FAC-SEC-001',
                'name' => 'Kamera CCTV Dome Lab Komputer',
                'building_code' => 'BLD-LAB-TERPADU',
                'room_code' => 'RM-LAB-101',
                'category_code' => 'FC-KEAMANAN',
                'specifications' => 'IP Camera 4MP PoE dengan night vision.',
                'condition' => FacilityCondition::Good->value,
                'is_active' => true,
            ],
        ];

        foreach ($facilities as $item) {
            $building = $buildings[$item['building_code']] ?? null;
            $categoryId = $categories[$item['category_code']] ?? null;

            if (! $building || ! $categoryId) {
                continue;
            }

            Facility::updateOrCreate(
                ['code' => $item['code']],
                [
                    'location_id' => $building->location_id,
                    'building_id' => $building->id,
                    'room_id' => $item['room_code'] ? ($rooms[$item['room_code']] ?? null) : null,
                    'facility_category_id' => $categoryId,
                    'name' => $item['name'],
                    'specifications' => $item['specifications'],
                    'condition' => $item['condition'],
                    'is_active' => $item['is_active'],
                ]
            );
        }
    }
}
