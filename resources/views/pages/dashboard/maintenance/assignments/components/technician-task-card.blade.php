@props(['assignment'])

@php
    $isPreventive = $assignment->report_id === null && $assignment->maintenance_schedule_id !== null;
@endphp

<x-ui.card dusk="technician-task-card-{{ $assignment->id }}" class="space-y-4 p-4 sm:p-5">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-medium text-muted-foreground">
                @if ($isPreventive)
                    Preventif
                @else
                    Tiket {{ $assignment->report?->ticket_number ?? '—' }}
                @endif
            </p>
            <h2 class="mt-1 truncate text-sm font-semibold text-foreground">
                {{ $isPreventive ? ($assignment->maintenanceSchedule?->title ?? 'Jadwal tidak tersedia') : ($assignment->report?->title ?? 'Laporan tidak tersedia') }}
            </h2>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            @if ($isPreventive)
                <x-ui.badge variant="primary">Preventif</x-ui.badge>
            @endif
            <x-assignments::assignment-status-badge :status="$assignment->status" />
        </div>
    </div>

    <div class="grid gap-3 text-xs sm:grid-cols-2">
        <div>
            <p class="font-medium text-muted-foreground">Fasilitas</p>
            <p class="mt-1 text-foreground">
                {{ $isPreventive ? ($assignment->maintenanceSchedule?->facility?->name ?? 'Fasilitas tidak tersedia') : ($assignment->report?->facility?->name ?? '—') }}
            </p>
        </div>
        <div>
            <p class="font-medium text-muted-foreground">Tenggat penyelesaian SLA</p>
            <p class="mt-1 text-foreground">{{ $assignment->sla_resolution_due_at?->format('d M Y, H:i') ?? '—' }}</p>
        </div>
    </div>

    <div class="flex justify-end border-t border-border pt-3">
        <x-ui.button
            href="{{ route('maintenance.assignments.my-tasks.show', $assignment) }}"
            variant="outline"
            size="sm"
            class="gap-1.5"
            dusk="technician-task-detail-{{ $assignment->id }}"
        >
            Detail Tugas
            <x-lucide-arrow-up-right class="h-3.5 w-3.5" />
        </x-ui.button>
    </div>
</x-ui.card>
