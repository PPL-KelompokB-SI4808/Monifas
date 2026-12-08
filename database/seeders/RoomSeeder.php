<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $buildings = Building::pluck('id', 'code');

        $rooms = [
            [
                'building_code' => 'BLD-REKTORAT',
                'code' => 'RM-REK-101',
                'name' => 'Lobi & Layanan Terpadu',
                'function_type' => 'Umum',
                'floor' => 1,
                'capacity' => 50,
                'description' => 'Area penerimaan tamu dan layanan administrasi mahasiswa.',
                'is_active' => true,
            ],
            [
                'building_code' => 'BLD-REKTORAT',
                'code' => 'RM-REK-201',
                'name' => 'Ruang Rapat Senat',
                'function_type' => 'Ruang Rapat',
                'floor' => 2,
                'capacity' => 30,
                'description' => 'Ruang rapat utama pimpinan dan senat.',
                'is_active' => true,
            ],
            [
                'building_code' => 'BLD-KULIAH-A',
                'code' => 'RM-GKA-101',
                'name' => 'Ruang Kuliah A-101',
                'function_type' => 'Ruang Kuliah',
                'floor' => 1,
                'capacity' => 45,
                'description' => 'Ruang kelas reguler dilengkapi proyektor dan AC sentral.',
                'is_active' => true,
            ],
            [
                'building_code' => 'BLD-KULIAH-A',
                'code' => 'RM-GKA-202',
                'name' => 'Ruang Kuliah A-202',
                'function_type' => 'Ruang Kuliah',
                'floor' => 2,
                'capacity' => 40,
                'description' => 'Ruang kelas lantai 2 sisi timur.',
                'is_active' => true,
            ],
            [
                'building_code' => 'BLD-LAB-TERPADU',
                'code' => 'RM-LAB-101',
                'name' => 'Lab Komputer Dasar',
                'function_type' => 'Laboratorium',
                'floor' => 1,
                'capacity' => 40,
                'description' => 'Laboratorium praktikum pemrograman dasar.',
                'is_active' => true,
            ],
            [
                'building_code' => 'BLD-LAB-TERPADU',
                'code' => 'RM-LAB-201',
                'name' => 'Lab Jaringan & Server',
                'function_type' => 'Laboratorium',
                'floor' => 2,
                'capacity' => 32,
                'description' => 'Laboratorium jaringan komputer dan ruang rak server.',
                'is_active' => true,
            ],
            [
                'building_code' => 'BLD-KULIAH-B',
                'code' => 'RM-GKB-101',
                'name' => 'Ruang Seminar B-101',
                'function_type' => 'Ruang Seminar',
                'floor' => 1,
                'capacity' => 80,
                'description' => 'Ruang seminar dan workshop Kampus B.',
                'is_active' => true,
            ],
        ];

        foreach ($rooms as $roomData) {
            $buildingId = $buildings[$roomData['building_code']] ?? null;

            if (! $buildingId) {
                continue;
            }

            Room::updateOrCreate(
                ['code' => $roomData['code']],
                [
                    'building_id' => $buildingId,
                    'name' => $roomData['name'],
                    'floor' => $roomData['floor'],
                    'capacity' => $roomData['capacity'],
                    'description' => $roomData['description'],
                    'is_active' => $roomData['is_active'],
                ]
            );
        }
    }
}
