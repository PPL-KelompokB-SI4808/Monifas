<?php

namespace Database\Seeders;

use App\Models\AreaZone;
use App\Models\Building;
use App\Models\Location;
use Illuminate\Database\Seeder;

class BuildingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = Location::pluck('id', 'code');
        $zones = AreaZone::pluck('id', 'code');

        $buildings = [
            [
                'code' => 'BLD-REKTORAT',
                'name' => 'Gedung Rektorat',
                'location_id' => $locations['LOC-KMP-A'] ?? null,
                'area_zone_id' => $zones['ZONE-SELATAN'] ?? null,
                'description' => 'Gedung pusat administrasi dan manajemen operasional kampus.',
                'total_floors' => 4,
                'is_active' => true,
            ],
            [
                'code' => 'BLD-KULIAH-A',
                'name' => 'Gedung Kuliah A',
                'location_id' => $locations['LOC-KMP-A-GDA'] ?? ($locations['LOC-KMP-A'] ?? null),
                'area_zone_id' => $zones['ZONE-UTARA'] ?? null,
                'description' => 'Gedung perkuliahan utama dengan ruang kelas dan ruang dosen.',
                'total_floors' => 5,
                'is_active' => true,
            ],
            [
                'code' => 'BLD-LAB-TERPADU',
                'name' => 'Gedung Laboratorium Terpadu',
                'location_id' => $locations['LOC-KMP-A-LAB'] ?? ($locations['LOC-KMP-A'] ?? null),
                'area_zone_id' => $zones['ZONE-LAB'] ?? null,
                'description' => 'Gedung laboratorium komputer, jaringan, dan riset terapan.',
                'total_floors' => 3,
                'is_active' => true,
            ],
            [
                'code' => 'BLD-KULIAH-B',
                'name' => 'Gedung Kuliah B',
                'location_id' => $locations['LOC-KMP-B-GDA'] ?? ($locations['LOC-KMP-B'] ?? null),
                'area_zone_id' => $zones['ZONE-TIMUR'] ?? null,
                'description' => 'Gedung perkuliahan dan seminar cabang Kampus B.',
                'total_floors' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($buildings as $buildingData) {
            if (! $buildingData['location_id']) {
                continue;
            }

            Building::updateOrCreate(
                ['code' => $buildingData['code']],
                $buildingData
            );
        }
    }
}
