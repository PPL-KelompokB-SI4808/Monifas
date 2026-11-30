<?php

namespace Database\Seeders;

use App\Models\AreaZone;
use Illuminate\Database\Seeder;

class AreaZoneSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $zones = [
            [
                'code' => 'ZONE-UTARA',
                'name' => 'Zona Akademik Utara',
                'description' => 'Mencakup gedung perkuliahan utama dan area administrasi bagian utara Kampus A.',
            ],
            [
                'code' => 'ZONE-SELATAN',
                'name' => 'Zona Akademik Selatan',
                'description' => 'Mencakup gedung rektorat, perpustakaan, dan fasilitas mahasiswa bagian selatan.',
            ],
            [
                'code' => 'ZONE-LAB',
                'name' => 'Zona Laboratorium & Riset',
                'description' => 'Area khusus laboratorium komputer, teknik, dan fasilitas penelitian.',
            ],
            [
                'code' => 'ZONE-TIMUR',
                'name' => 'Zona Kampus Timur',
                'description' => 'Area operasional gedung perkuliahan dan aula serbaguna di Kampus B.',
            ],
        ];

        foreach ($zones as $zoneData) {
            AreaZone::updateOrCreate(
                ['code' => $zoneData['code']],
                $zoneData
            );
        }
    }
}
