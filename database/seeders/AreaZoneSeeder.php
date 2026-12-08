<?php

namespace Database\Seeders;

use App\Models\AreaZone;
use App\Models\Location;
use Illuminate\Database\Seeder;

class AreaZoneSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = Location::pluck('id', 'code');

        $zones = [
            [
                'code' => 'ZONE-UTARA',
                'location_id' => $locations['LOC-KMP-A'] ?? null,
                'name' => 'Zona Akademik Utara',
                'block_coordinates' => '-6.2607, 106.7816',
                'operating_hours_start' => '06:00:00',
                'operating_hours_end' => '21:00:00',
                'pic_name' => 'Koordinator Zona Utara',
                'pic_contact_phone' => '081200010001',
                'description' => 'Mencakup gedung perkuliahan utama dan area administrasi bagian utara Kampus A.',
                'coverage_notes' => 'Area Gedung Kuliah A dan fasilitas kelas reguler.',
                'is_active' => true,
            ],
            [
                'code' => 'ZONE-SELATAN',
                'location_id' => $locations['LOC-KMP-A'] ?? null,
                'name' => 'Zona Akademik Selatan',
                'block_coordinates' => '-6.2618, 106.7824',
                'operating_hours_start' => '07:00:00',
                'operating_hours_end' => '20:00:00',
                'pic_name' => 'Koordinator Zona Selatan',
                'pic_contact_phone' => '081200010002',
                'description' => 'Mencakup gedung rektorat, perpustakaan, dan fasilitas mahasiswa bagian selatan.',
                'coverage_notes' => 'Area Gedung Rektorat dan layanan administrasi terpadu.',
                'is_active' => true,
            ],
            [
                'code' => 'ZONE-LAB',
                'location_id' => $locations['LOC-KMP-A-LAB'] ?? ($locations['LOC-KMP-A'] ?? null),
                'name' => 'Zona Laboratorium & Riset',
                'block_coordinates' => '-6.2612, 106.7830',
                'operating_hours_start' => '07:00:00',
                'operating_hours_end' => '22:00:00',
                'pic_name' => 'Koordinator Zona Lab',
                'pic_contact_phone' => '081200010003',
                'description' => 'Area khusus laboratorium komputer, teknik, dan fasilitas penelitian.',
                'coverage_notes' => 'Area Gedung Laboratorium Terpadu dan ruang server.',
                'is_active' => true,
            ],
            [
                'code' => 'ZONE-TIMUR',
                'location_id' => $locations['LOC-KMP-B'] ?? null,
                'name' => 'Zona Kampus Timur',
                'block_coordinates' => '-6.2250, 106.9004',
                'operating_hours_start' => '06:30:00',
                'operating_hours_end' => '21:00:00',
                'pic_name' => 'Koordinator Kampus Timur',
                'pic_contact_phone' => '081200010004',
                'description' => 'Area operasional gedung perkuliahan dan aula serbaguna di Kampus B.',
                'coverage_notes' => 'Seluruh area Kampus B dan Gedung Kuliah B.',
                'is_active' => true,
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
