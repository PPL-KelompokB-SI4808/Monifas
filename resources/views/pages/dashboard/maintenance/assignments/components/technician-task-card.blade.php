@props(['assignment'])

<x-ui.card dusk="technician-task-card-{{ $assignment->id }}" class="space-y-4 p-4 sm:p-5">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-medium text-muted-foreground">
                Tiket {{ $assignment->report?->ticket_number ?? '—' }}
            </p>
            <h2 class="mt-1 truncate text-sm font-semibold text-foreground">
                {{ $assignment->report?->title ?? 'Laporan tidak tersedia' }}
            </h2>
        </div>
        <x-assignments::assignment-status-badge :status="$assignment->status" />
    </div>

    <div class="grid gap-3 text-xs sm:grid-cols-2">
        <div>
            <p class="font-medium text-muted-foreground">Fasilitas</p>
            <p class="mt-1 text-foreground">{{ $assignment->report?->facility?->name ?? '—' }}</p>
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
