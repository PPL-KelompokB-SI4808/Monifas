<x-layouts.dashboard title="Tambah Jadwal Pemeliharaan">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Tambah Jadwal Pemeliharaan</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">Tentukan fasilitas dan interval pemeliharaan preventif.</p>
            </div>
            <x-ui.button href="{{ route('maintenance.schedules.index') }}" variant="outline" class="w-full gap-2 sm:w-auto">
                <x-lucide-arrow-left class="h-4 w-4" />
                Kembali
            </x-ui.button>
        </div>

        <x-maintenance-schedules::schedule-form
            :facilities="$facilities"
            :intervals="$intervals"
            :action="route('maintenance.schedules.store')"
            method="POST"
        />
    </div>
</x-layouts.dashboard>
