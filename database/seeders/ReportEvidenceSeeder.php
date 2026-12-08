<?php

namespace Database\Seeders;

use App\Enums\EvidenceMediaType;
use App\Models\Report;
use App\Models\ReportEvidence;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReportEvidenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $fallbackUser = User::where('email', 'reporter@monifas.id')->first()
            ?? User::where('email', 'admin@monifas.id')->first();

        if (! $fallbackUser) {
            return;
        }

        $reports = Report::all()->keyBy('ticket_number');

        $evidences = [
            [
                'ticket_number' => 'MON-2026-0001',
                'file_path' => 'report-evidences/ac-a101-tetesan.jpg',
                'original_name' => 'ac-a101-tetesan.jpg',
                'mime_type' => 'image/jpeg',
                'media_type' => EvidenceMediaType::Image->value,
                'file_size' => 245760,
                'caption' => 'Kondisi tetesan air dari unit indoor AC Ruang A-101.',
            ],
            [
                'ticket_number' => 'MON-2026-0003',
                'file_path' => 'report-evidences/panel-mdp-rektorat.jpg',
                'original_name' => 'panel-mdp-rektorat.jpg',
                'mime_type' => 'image/jpeg',
                'media_type' => EvidenceMediaType::Image->value,
                'file_size' => 312400,
                'caption' => 'Foto panel MDP lobi rektorat sebelum penanganan.',
            ],
            [
                'ticket_number' => 'MON-2026-0005',
                'file_path' => 'report-evidences/pompa-booster-sesudah.jpg',
                'original_name' => 'pompa-booster-sesudah.jpg',
                'mime_type' => 'image/jpeg',
                'media_type' => EvidenceMediaType::Image->value,
                'file_size' => 198500,
                'caption' => 'Kondisi sambungan flange pompa booster setelah perbaikan.',
            ],
        ];

        foreach ($evidences as $data) {
            $report = $reports[$data['ticket_number']] ?? null;

            if (! $report) {
                continue;
            }

            ReportEvidence::updateOrCreate(
                [
                    'report_id' => $report->id,
                    'file_path' => $data['file_path'],
                ],
                [
                    'uploaded_by' => $report->reporter_id ?? $fallbackUser->id,
                    'original_name' => $data['original_name'],
                    'mime_type' => $data['mime_type'],
                    'media_type' => $data['media_type'],
                    'file_size' => $data['file_size'],
                    'caption' => $data['caption'],
                ]
            );
        }
    }
}
