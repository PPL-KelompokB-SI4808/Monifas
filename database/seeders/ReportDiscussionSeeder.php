<?php

namespace Database\Seeders;

use App\Models\Report;
use App\Models\ReportDiscussion;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReportDiscussionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $supervisor = User::where('email', 'supervisor@monifas.id')->first();
        $technician = User::where('email', 'technician@monifas.id')->first();
        $reporter = User::where('email', 'reporter@monifas.id')->first();

        if (! $supervisor || ! $technician || ! $reporter) {
            return;
        }

        $reports = Report::all()->keyBy('ticket_number');

        $discussions = [
            [
                'ticket_number' => 'MON-2026-0003',
                'user_id' => $supervisor->id,
                'message' => 'Laporan darurat sudah diverifikasi. Teknisi listrik segera menuju Lobi Rektorat.',
                'is_follow_up_note' => true,
            ],
            [
                'ticket_number' => 'MON-2026-0003',
                'user_id' => $technician->id,
                'message' => 'Siap, sedang membawa thermal camera dan peralatan isolasi ke lokasi.',
                'is_follow_up_note' => false,
            ],
            [
                'ticket_number' => 'MON-2026-0005',
                'user_id' => $reporter->id,
                'message' => 'Terima kasih, aliran air di lantai 2 Gedung B sudah kembali normal.',
                'is_follow_up_note' => false,
            ],
        ];

        foreach ($discussions as $data) {
            $report = $reports[$data['ticket_number']] ?? null;

            if (! $report) {
                continue;
            }

            ReportDiscussion::updateOrCreate(
                [
                    'report_id' => $report->id,
                    'user_id' => $data['user_id'],
                    'message' => $data['message'],
                ],
                [
                    'is_follow_up_note' => $data['is_follow_up_note'],
                ]
            );
        }
    }
}
