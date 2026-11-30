@props(['summary' => []])

@php
    $approaching = (int) ($summary['approaching_deadline'] ?? 0);
    $overdue = (int) ($summary['overdue'] ?? 0);
@endphp

@if ($approaching > 0 || $overdue > 0)
    <div
        role="alert"
        class="flex flex-col gap-3 rounded-xl border border-warning/40 bg-warning/10 p-4 sm:flex-row sm:items-center"
    >
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-warning/15 text-warning">
            <x-lucide-alert-triangle class="h-5 w-5" />
        </div>
        <div>
            <h2 class="text-sm font-bold text-foreground">Perlu perhatian pada tenggat SLA</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ number_format($overdue) }} penugasan aktif terlambat dan
                {{ number_format($approaching) }} penugasan mendekati tenggat.
            </p>
        </div>
    </div>
@endif
