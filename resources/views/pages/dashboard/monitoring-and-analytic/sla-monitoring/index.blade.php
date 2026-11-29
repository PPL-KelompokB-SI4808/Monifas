<x-layouts.dashboard title="Pemantauan SLA">
    <div class="space-y-6 pb-8">
        <x-sla-monitoring::header
            :filters="$filters"
            :filter-options="$filterOptions"
        />

        <x-sla-monitoring::alert-banner :summary="$summary" />
        <x-sla-monitoring::kpi-cards :summary="$summary" />
        <x-sla-monitoring::severity-matrix :breakdown="$priorityBreakdown" />
        <x-sla-monitoring::active-tickets-table :assignments="$activeAssignments" />
        <x-sla-monitoring::sla-overdue-breach-table :breach-logs="$breachLogs" />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <x-sla-monitoring::technician-leaderboard :evaluations="$officerEvaluation" />
            </div>
            <div class="lg:col-span-4">
                <x-sla-monitoring::workload-distribution :workload="$workloadDistribution" />
            </div>
        </div>
    </div>
</x-layouts.dashboard>
