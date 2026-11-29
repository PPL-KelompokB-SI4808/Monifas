<?php

namespace App\Console\Commands;

use App\Services\MonitoringAndAnalytic\SlaMonitoring\SlaMonitoringService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sla:sync')]
#[Description('Sinkronkan log dan pelanggaran SLA penugasan.')]
class SyncSlaLogsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SlaMonitoringService $slaMonitoringService): int
    {
        $counts = $slaMonitoringService->syncLogs();

        $this->info(sprintf(
            'Log dibuat: %d; diperbarui: %d; pelanggaran baru: %d.',
            $counts['created'],
            $counts['updated'],
            $counts['new_breaches']
        ));

        return self::SUCCESS;
    }
}
