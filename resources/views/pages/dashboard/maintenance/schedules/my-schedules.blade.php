<x-layouts.dashboard title="Jadwal Saya">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-foreground">Jadwal Saya</h1>
            <p class="mt-0.5 text-xs text-muted-foreground">Jadwal pemeliharaan preventif yang ditugaskan kepada Anda.</p>
        </div>

        <x-maintenance-schedules::my-schedule-table :schedules="$schedules" />
    </div>
</x-layouts.dashboard>
