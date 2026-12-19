@props(['summary' => []])

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
    <x-ui.card class="p-5">
        <span class="text-xs font-medium text-muted-foreground">Compliance Rate</span>
        <p class="mt-2 text-2xl font-bold text-foreground" dusk="sla-compliance-rate">
            @if (($summary['compliance_rate'] ?? null) === null)
                —
            @else
                {{ number_format((float) $summary['compliance_rate'], 1, ',', '.') }}%
            @endif
        </p>
    </x-ui.card>

    <x-ui.card class="p-5">
        <span class="text-xs font-medium text-muted-foreground">Tugas Aktif</span>
        <p class="mt-2 text-2xl font-bold text-foreground">
            {{ number_format((int) ($summary['active_assignments'] ?? 0)) }}
        </p>
    </x-ui.card>

    <x-ui.card class="p-5">
        <span class="text-xs font-medium text-muted-foreground">Mendekati Tenggat</span>
        <p class="mt-2 text-2xl font-bold text-warning">
            {{ number_format((int) ($summary['approaching_deadline'] ?? 0)) }}
        </p>
    </x-ui.card>

    <x-ui.card class="p-5">
        <span class="text-xs font-medium text-muted-foreground">Terlambat</span>
        <p class="mt-2 text-2xl font-bold text-error">
            {{ number_format((int) ($summary['overdue'] ?? 0)) }}
        </p>
    </x-ui.card>

    <x-ui.card class="p-5">
        <span class="text-xs font-medium text-muted-foreground">Tercapai</span>
        <p class="mt-2 text-2xl font-bold text-success">
            {{ number_format((int) ($summary['met'] ?? 0)) }}
        </p>
    </x-ui.card>
</div>
