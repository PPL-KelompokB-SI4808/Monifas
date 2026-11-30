<?php

namespace Database\Seeders;

use App\Enums\CampaignStatus;
use App\Models\Building;
use App\Models\FacilityCategory;
use App\Models\MaintenanceCampaign;
use App\Models\User;
use Illuminate\Database\Seeder;

class MaintenanceCampaignSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@monifas.id')->first();
        $buildings = Building::pluck('id', 'code');
        $categories = FacilityCategory::pluck('id', 'code');

        if (! $admin) {
            return;
        }

        $now = now();

        $campaigns = [
            [
                'title' => 'Gerakan Hemat Energi & Perawatan AC Kampus',
                'building_code' => 'BLD-KULIAH-A',
                'category_code' => 'FC-HVAC',
                'objective' => 'Mengurangi konsumsi listrik AC sebesar 15% dan mencegah kebocoran unit pendingin di ruang kelas.',
                'content' => 'Pastikan suhu AC disetel pada 24°C, tutup pintu dan jendela saat AC menyala, serta laporkan segera jika terdengar suara bising atau tetesan air.',
                'banner_path' => null,
                'start_date' => $now->copy()->subDays(5)->toDateString(),
                'end_date' => $now->copy()->addDays(25)->toDateString(),
                'status' => CampaignStatus::Active->value,
            ],
            [
                'title' => 'Audit Keselamatan Kelistrikan Laboratorium',
                'building_code' => 'BLD-LAB-TERPADU',
                'category_code' => 'FC-LISTRIK',
                'objective' => 'Memastikan seluruh panel MCB, grounding, dan stop kontak laboratorium bebas dari beban berlebih.',
                'content' => 'Seluruh pengguna lab diimbau tidak menggunakan stop kontak bertumpuk dan melaporkan kabel terkelupas atau colokan longgar melalui MONIFAS.',
                'banner_path' => null,
                'start_date' => $now->copy()->addDays(5)->toDateString(),
                'end_date' => $now->copy()->addDays(20)->toDateString(),
                'status' => CampaignStatus::Scheduled->value,
            ],
            [
                'title' => 'Pekan Kebersihan & Sanitasi Gedung B',
                'building_code' => 'BLD-KULIAH-B',
                'category_code' => 'FC-PLUMBING',
                'objective' => 'Menjaga kelancaran saluran sanitasi dan ketersediaan air bersih di seluruh lantai Gedung B.',
                'content' => 'Kampanye pemeriksaan keran, flush toilet, dan pompa air Gedung B telah selesai dilaksanakan bersama tim teknisi dan pengguna fasilitas.',
                'banner_path' => null,
                'start_date' => $now->copy()->subDays(30)->toDateString(),
                'end_date' => $now->copy()->subDays(5)->toDateString(),
                'status' => CampaignStatus::Ended->value,
            ],
        ];

        foreach ($campaigns as $data) {
            $buildingId = $buildings[$data['building_code']] ?? null;
            $categoryId = $categories[$data['category_code']] ?? null;

            if (! $buildingId || ! $categoryId) {
                continue;
            }

            MaintenanceCampaign::updateOrCreate(
                ['title' => $data['title']],
                [
                    'created_by' => $admin->id,
                    'building_id' => $buildingId,
                    'facility_category_id' => $categoryId,
                    'objective' => $data['objective'],
                    'content' => $data['content'],
                    'banner_path' => $data['banner_path'],
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'status' => $data['status'],
                ]
            );
        }
    }
}
