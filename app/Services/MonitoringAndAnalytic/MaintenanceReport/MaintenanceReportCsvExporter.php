<?php

namespace App\Services\MonitoringAndAnalytic\MaintenanceReport;

use App\Models\Repair;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceReportCsvExporter
{
    /**
     * Column headers for the exported maintenance report CSV.
     *
     * @var list<string>
     */
    private const HEADERS = [
        'ID Perbaikan',
        'Tanggal Mulai',
        'Tanggal Selesai',
        'Fasilitas',
        'Lokasi',
        'Gedung',
        'Jenis Pemeliharaan',
        'Kategori Kerusakan',
        'Teknisi',
        'Status',
        'Total Biaya Material (IDR)',
        'Material Digunakan',
        'Tindakan Teknis',
    ];

    /**
     * Stream a UTF-8 BOM CSV export (Excel-compatible) for the provided repairs.
     *
     * @param  Collection<int, Repair>  $repairs
     */
    public function export(Collection $repairs): StreamedResponse
    {
        $filename = 'maintenance-report-'.Carbon::now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($repairs): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADERS);

            foreach ($repairs as $repair) {
                fputcsv($handle, $repair->toMaintenanceReportRow());
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
