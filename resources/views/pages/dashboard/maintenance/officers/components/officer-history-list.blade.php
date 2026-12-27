@props([
    'history',
])

<x-ui.card class="space-y-4 p-5 sm:p-6">
    <div>
        <h2 class="text-sm font-semibold text-foreground">Riwayat Penugasan</h2>
        <p class="mt-1 text-xs text-muted-foreground">Catatan aktivitas penugasan petugas.</p>
    </div>

    @forelse ($history as $entry)
        <div class="flex flex-col gap-2 border-l-2 border-border py-1 pl-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1 text-xs text-foreground">
                <p class="font-semibold">
                    {{ $entry->report?->ticket_number ?? 'Penugasan #' . $entry->id }}
                </p>
                @if ($entry->report?->title)
                    <p class="text-muted-foreground">{{ $entry->report->title }}</p>
                @endif
                <p class="text-[11px] text-muted-foreground">
                    {{ $entry->created_at?->format('d M Y H:i') ?? 'Waktu tidak tersedia' }}
                </p>
            </div>
            <x-ui.badge>{{ $entry->status->label() }}</x-ui.badge>
        </div>
    @empty
        <div class="rounded-lg border border-dashed border-border px-4 py-6 text-center">
            <x-lucide-clock-3 class="mx-auto h-5 w-5 text-muted-foreground" />
            <p class="mt-2 text-xs font-medium text-foreground">Belum ada riwayat penugasan</p>
        </div>
    @endforelse

    @if ($history->hasPages())
        <div class="border-t border-border pt-3">
            {{ $history->links() }}
        </div>
    @endif
</x-ui.card>
