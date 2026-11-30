<?php

namespace Database\Seeders;

use App\Models\Feedback;
use App\Models\Repair;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;

class FeedbackSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@monifas.id')->first();
        $reports = Report::all()->keyBy('ticket_number');

        $feedbacks = [
            [
                'ticket_number' => 'MON-2026-0005',
                'rating' => 5,
                'comment' => 'Penanganan sangat cepat dan rapi. Tekanan air di Gedung B langsung kembali normal.',
                'admin_response' => 'Terima kasih atas laporannya. Kami senang fasilitas air bersih telah kembali berfungsi optimal.',
                'responded_by' => $admin?->id,
                'responded_at' => now()->subDays(2),
            ],
            [
                'ticket_number' => 'MON-2026-0006',
                'rating' => 4,
                'comment' => 'Plafon sudah terpasang rapi kembali, hanya sedikit debu tersisa di meja rapat setelah pekerjaan selesai.',
                'admin_response' => null,
                'responded_by' => null,
                'responded_at' => null,
            ],
        ];

        foreach ($feedbacks as $data) {
            $report = $reports[$data['ticket_number']] ?? null;

            if (! $report || ! $report->reporter_id) {
                continue;
            }

            $repair = Repair::where('report_id', $report->id)->first();

            Feedback::updateOrCreate(
                ['report_id' => $report->id],
                [
                    'repair_id' => $repair?->id,
                    'user_id' => $report->reporter_id,
                    'rating' => $data['rating'],
                    'comment' => $data['comment'],
                    'admin_response' => $data['admin_response'],
                    'responded_by' => $data['responded_by'],
                    'responded_at' => $data['responded_at'],
                ]
            );
        }
    }
}
