<x-layouts.dashboard title="Edit Jadwal Pemeliharaan">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Edit Jadwal Pemeliharaan</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">Perbarui interval dan informasi jadwal preventif.</p>
            </div>
            <x-ui.button href="{{ route('maintenance.schedules.show', $schedule) }}" variant="outline" class="w-full gap-2 sm:w-auto">
                <x-lucide-arrow-left class="h-4 w-4" />
                Kembali
            </x-ui.button>
        </div>

        <x-maintenance-schedules::schedule-form
            :schedule="$schedule"
            :facilities="$facilities"
            :intervals="$intervals"
            :action="route('maintenance.schedules.update', $schedule)"
            method="PUT"
        />
    </div>
</x-layouts.dashboard>
