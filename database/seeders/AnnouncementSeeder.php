<?php

namespace Database\Seeders;

use App\Enums\AnnouncementStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Building;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@monifas.id')->first();
        $buildings = Building::pluck('id', 'code');

        if (! $admin) {
            return;
        }

        $now = now();

        $announcements = [
            [
                'title' => 'Pemeliharaan Panel Listrik Gedung Rektorat',
                'content' => 'Akan dilakukan pemeriksaan berkala dan pengencangan busbar panel distribusi utama (MDP) Gedung Rektorat pada akhir pekan ini. Mohon matikan perangkat elektronik sebelum meninggalkan ruangan.',
                'category' => 'Pemeliharaan',
                'target_role' => null,
                'target_building_id' => $buildings['BLD-REKTORAT'] ?? null,
                'publish_at' => $now->copy()->subDays(1),
                'expires_at' => $now->copy()->addDays(7),
                'status' => AnnouncementStatus::Published->value,
            ],
            [
                'title' => 'Peningkatan Kecepatan Penanganan SLA Darurat',
                'content' => 'Kepada seluruh teknisi dan penyelia, target waktu respons untuk laporan prioritas Darurat kini diperketat menjadi maksimal 1 jam sejak laporan diverifikasi.',
                'category' => 'Operasional',
                'target_role' => UserRole::Technician->value,
                'target_building_id' => null,
                'publish_at' => $now->copy()->subDays(2),
                'expires_at' => $now->copy()->addDays(14),
                'status' => AnnouncementStatus::Published->value,
            ],
            [
                'title' => 'Jadwal Pembersihan AC Ruang Kuliah A',
                'content' => 'Tim pemeliharaan HVAC akan melakukan pencucian rutin seluruh unit AC di Gedung Kuliah A secara bertahap mulai minggu depan.',
                'category' => 'Jadwal',
                'target_role' => UserRole::FacilityUser->value,
                'target_building_id' => $buildings['BLD-KULIAH-A'] ?? null,
                'publish_at' => $now->copy()->addDays(3),
                'expires_at' => $now->copy()->addDays(15),
                'status' => AnnouncementStatus::Scheduled->value,
            ],
            [
                'title' => 'Draf Panduan Pelaporan Kerusakan Aset Publik',
                'content' => 'Materi sosialisasi fitur pelaporan kerusakan tanpa login (tamu) melalui pemindaian QR code di setiap ruangan.',
                'category' => 'Informasi',
                'target_role' => null,
                'target_building_id' => null,
                'publish_at' => $now->copy()->addDays(7),
                'expires_at' => $now->copy()->addDays(30),
                'status' => AnnouncementStatus::Draft->value,
            ],
        ];

        foreach ($announcements as $data) {
            Announcement::updateOrCreate(
                ['title' => $data['title']],
                array_merge($data, ['created_by' => $admin->id])
            );
        }
    }
}
