@props([
    'filters' => [],
    'filterOptions' => [],
])

@php
    $officers = $filterOptions['officers'] ?? collect();
    $priorities = $filterOptions['priorities'] ?? collect();
@endphp

<div class="space-y-4">
    <div>
        <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-primary"></span>
            <span class="text-xs font-bold uppercase tracking-wider text-primary">Monitoring &amp; Analytic</span>
        </div>
        <h1 class="mt-1 text-xl font-bold tracking-tight text-foreground sm:text-2xl">
            Pemantauan SLA Penugasan
        </h1>
        <p class="mt-1 text-sm text-muted-foreground">
            Pantau tenggat penyelesaian, kepatuhan SLA, dan riwayat pelanggaran penugasan.
        </p>
    </div>

    <x-ui.card class="p-4 sm:p-5">
        <form
            method="GET"
            action="{{ route('monitoring-and-analytic.sla-monitoring.index') }}"
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5"
            dusk="sla-monitoring-filters"
        >
            <div class="space-y-1">
                <label for="sla-start-date" class="block text-xs font-medium text-muted-foreground">Tanggal Mulai</label>
                <input
                    id="sla-start-date"
                    type="date"
                    name="start_date"
                    value="{{ $filters['start_date'] ?? '' }}"
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground focus:border-primary focus:outline-none"
                    dusk="sla-filter-start-date"
                />
            </div>

            <div class="space-y-1">
                <label for="sla-end-date" class="block text-xs font-medium text-muted-foreground">Tanggal Akhir</label>
                <input
                    id="sla-end-date"
                    type="date"
                    name="end_date"
                    value="{{ $filters['end_date'] ?? '' }}"
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground focus:border-primary focus:outline-none"
                    dusk="sla-filter-end-date"
                />
            </div>

            <div class="space-y-1">
                <label for="sla-officer" class="block text-xs font-medium text-muted-foreground">Petugas</label>
                <select
                    id="sla-officer"
                    name="officer_id"
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground focus:border-primary focus:outline-none"
                    dusk="sla-filter-officer"
                >
                    <option value="">Semua Petugas</option>
                    @foreach ($officers as $officer)
                        <option
                            value="{{ $officer->id }}"
                            @selected((string) ($filters['officer_id'] ?? '') === (string) $officer->id)
                        >
                            {{ $officer->user?->name ?? $officer->employee_code }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label for="sla-priority" class="block text-xs font-medium text-muted-foreground">Prioritas</label>
                <select
                    id="sla-priority"
                    name="priority_id"
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground focus:border-primary focus:outline-none"
                    dusk="sla-filter-priority"
                >
                    <option value="">Semua Prioritas</option>
                    @foreach ($priorities as $priority)
                        <option
                            value="{{ $priority->id }}"
                            @selected((string) ($filters['priority_id'] ?? '') === (string) $priority->id)
                        >
                            {{ $priority->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <x-ui.button type="submit" size="sm" class="flex-1" dusk="sla-filter-submit">
                    <x-lucide-filter class="h-3.5 w-3.5" />
                    Terapkan
                </x-ui.button>
                <x-ui.button
                    variant="outline"
                    size="sm"
                    href="{{ route('monitoring-and-analytic.sla-monitoring.index') }}"
                >
                    Reset
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
