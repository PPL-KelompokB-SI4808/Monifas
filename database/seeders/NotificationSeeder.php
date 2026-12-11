<?php

namespace Database\Seeders;

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $notificationsByEmail = [
            'admin@monifas.id' => [
                [
                    'type' => NotificationType::ReportStatusChanged->value,
                    'title' => 'Status Laporan MON-2026-0004 Berubah',
                    'message' => 'Laporan kerusakan Core Switch Lab Jaringan saat ini sedang ditangani oleh teknisi.',
                    'action_url' => '/dashboard/reporting/reports',
                    'is_read' => false,
                    'read_at' => null,
                ],
                [
                    'type' => NotificationType::NewAssignment->value,
                    'title' => 'Penugasan Baru Dibuat: Panel MDP Lobi Rektorat',
                    'message' => 'Tiket MON-2026-0003 telah ditugaskan ke teknisi lapangan dengan prioritas Darurat.',
                    'action_url' => '/dashboard/maintenance/assignments',
                    'is_read' => false,
                    'read_at' => null,
                ],
                [
                    'type' => NotificationType::SlaWarning->value,
                    'title' => 'Peringatan SLA: Tiket MON-2026-0004',
                    'message' => 'Tenggat penyelesaian SLA untuk perbaikan Core Switch Lab Jaringan mendekati batas waktu.',
                    'action_url' => '/dashboard/monitoring-and-analytic/sla-monitoring',
                    'is_read' => false,
                    'read_at' => null,
                ],
                [
                    'type' => NotificationType::SystemAlert->value,
                    'title' => 'Laporan Baru Menunggu Verifikasi',
                    'message' => 'Terdapat laporan baru (MON-2026-0001) mengenai AC Ruang A-101 yang perlu diverifikasi.',
                    'action_url' => '/dashboard/reporting/reports',
                    'is_read' => true,
                    'read_at' => now()->subHours(6),
                ],
            ],
            'management@monifas.id' => [
                [
                    'type' => NotificationType::SlaWarning->value,
                    'title' => 'Peringatan SLA Operasional: Gedung Teknik',
                    'message' => 'Terdapat penugasan perbaikan yang melewati target waktu penyelesaian SLA.',
                    'action_url' => '/dashboard/monitoring-and-analytic/sla-monitoring',
                    'is_read' => false,
                    'read_at' => null,
                ],
                [
                    'type' => NotificationType::ReportStatusChanged->value,
                    'title' => 'Laporan MON-2026-0005 Selesai Diperbaiki',
                    'message' => 'Perbaikan kebocoran pipa pompa booster Gedung B telah diselesaikan dan terverifikasi.',
                    'action_url' => '/dashboard/reporting/reports',
                    'is_read' => true,
                    'read_at' => now()->subDay(),
                ],
            ],
            'user@monifas.id' => [
                [
                    'type' => NotificationType::ReportStatusChanged->value,
                    'title' => 'Laporan MON-2026-0005 Selesai Diperbaiki',
                    'message' => 'Laporan kebocoran pipa pompa booster Gedung B telah selesai ditangani oleh teknisi. Silakan berikan umpan balik Anda.',
                    'action_url' => '/dashboard/reporting/reports',
                    'is_read' => true,
                    'read_at' => now()->subDays(2),
                ],
                [
                    'type' => NotificationType::ReportStatusChanged->value,
                    'title' => 'Laporan MON-2026-0002 Telah Diverifikasi',
                    'message' => 'Laporan proyektor Ruang A-202 telah diverifikasi oleh penyelia dan menunggu penugasan teknisi.',
                    'action_url' => '/dashboard/reporting/reports',
                    'is_read' => false,
                    'read_at' => null,
                ],
            ],
            'technician@monifas.id' => [
                [
                    'type' => NotificationType::NewAssignment->value,
                    'title' => 'Penugasan Baru: Panel MDP Lobi Rektorat',
                    'message' => 'Anda mendapat penugasan prioritas Darurat untuk tiket MON-2026-0003. Harap segera merespons sebelum batas SLA.',
                    'action_url' => '/dashboard/maintenance/assignments',
                    'is_read' => false,
                    'read_at' => null,
                ],
            ],
            'technician2@monifas.id' => [
                [
                    'type' => NotificationType::SlaWarning->value,
                    'title' => 'Pengingat SLA: Tiket MON-2026-0004',
                    'message' => 'Batas waktu penyelesaian SLA untuk perbaikan Core Switch Lab Jaringan tinggal kurang dari 12 jam.',
                    'action_url' => '/dashboard/maintenance/assignments',
                    'is_read' => false,
                    'read_at' => null,
                ],
            ],
            'supervisor@monifas.id' => [
                [
                    'type' => NotificationType::SystemAlert->value,
                    'title' => 'Laporan Baru Menunggu Verifikasi',
                    'message' => 'Terdapat laporan publik baru (MON-2026-0001) mengenai AC Ruang A-101 yang perlu diverifikasi.',
                    'action_url' => '/dashboard/reporting/reports',
                    'is_read' => false,
                    'read_at' => null,
                ],
                [
                    'type' => NotificationType::SlaWarning->value,
                    'title' => 'Peringatan SLA: Tiket MON-2026-0003',
                    'message' => 'Penugasan prioritas Darurat pada Panel MDP Lobi Rektorat perlu pemantauan SLA.',
                    'action_url' => '/dashboard/monitoring-and-analytic/sla-monitoring',
                    'is_read' => false,
                    'read_at' => null,
                ],
            ],
        ];

        foreach ($notificationsByEmail as $email => $items) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                continue;
            }

            foreach ($items as $item) {
                Notification::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'title' => $item['title'],
                    ],
                    $item
                );
            }
        }
    }
}
