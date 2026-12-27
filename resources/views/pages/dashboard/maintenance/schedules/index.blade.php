<x-layouts.dashboard title="Jadwal Pemeliharaan Preventif">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Jadwal Pemeliharaan Preventif</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">Atur jadwal berkala dan pantau tindak lanjut pemeliharaan fasilitas.</p>
            </div>
            <x-ui.button href="{{ route('maintenance.schedules.create') }}" class="w-full gap-2 sm:w-auto">
                <x-lucide-plus class="h-4 w-4" />
                Tambah Jadwal
            </x-ui.button>
        </div>

        @if (session('status'))
            <div class="flex items-center gap-2 rounded-xl border border-primary/20 bg-primary/10 px-4 py-3 text-xs font-medium text-primary">
                <x-lucide-check-circle-2 class="h-4 w-4 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="space-y-1 rounded-xl border border-border bg-secondary px-4 py-3 text-xs font-medium text-foreground">
                @foreach ($errors->all() as $error)
                    <p class="flex items-center gap-2">
                        <x-lucide-alert-circle class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ $error }}</span>
                    </p>
                @endforeach
            </div>
        @endif

        <x-maintenance-schedules::due-reminder-banner
            :upcoming-count="$upcomingCount"
            :overdue-count="$overdueCount"
        />

        <x-ui.card class="p-4 sm:p-5">
            <form method="GET" action="{{ route('maintenance.schedules.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto_auto] lg:items-end">
                <div>
                    <label for="due" class="block text-xs font-medium text-foreground">Jatuh tempo</label>
                    <select
                        name="due"
                        id="due"
                        class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="routine" @selected(request('due', 'routine') === 'routine')>Semua jadwal</option>
                        <option value="upcoming" @selected(request('due') === 'upcoming')>Segera jatuh tempo</option>
                        <option value="overdue" @selected(request('due') === 'overdue')>Terlambat</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-medium text-foreground">Status</label>
                    <select
                        name="status"
                        id="status"
                        class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="">Semua status</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div>
                    <label for="facility_id" class="block text-xs font-medium text-foreground">Fasilitas</label>
                    <select
                        name="facility_id"
                        id="facility_id"
                        class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="">Semua fasilitas</option>
                        @foreach ($facilities as $facility)
                            <option value="{{ $facility->id }}" @selected((string) request('facility_id') === (string) $facility->id)>
                                {{ $facility->name }} · {{ $facility->code }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-ui.button type="submit" dusk="schedule-filter-submit" class="w-full gap-2 sm:w-auto">
                    <x-lucide-filter class="h-4 w-4" />
                    Terapkan
                </x-ui.button>
                <x-ui.button href="{{ route('maintenance.schedules.index') }}" variant="outline" class="w-full sm:w-auto">
                    Reset
                </x-ui.button>
            </form>
        </x-ui.card>

        <x-maintenance-schedules::schedule-calendar-table :schedules="$schedules" />
    </div>
</x-layouts.dashboard>
