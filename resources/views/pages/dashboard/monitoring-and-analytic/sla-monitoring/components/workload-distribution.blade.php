@props(['workload' => collect()])

<x-ui.card class="p-5">
    <div class="border-b border-border pb-3">
        <h2 class="text-sm font-bold text-foreground sm:text-base">Beban Kerja Aktif</h2>
        <p class="mt-1 text-xs text-muted-foreground">Jumlah penugasan aktif per petugas.</p>
    </div>

    @if ($workload->isEmpty())
        <div class="py-8 text-center text-sm text-muted-foreground">
            Belum ada penugasan aktif.
        </div>
    @else
        <ul class="mt-4 divide-y divide-border">
            @foreach ($workload as $item)
                <li class="flex items-center justify-between gap-3 py-3">
                    <span class="truncate text-sm font-medium text-foreground">{{ $item['officer_name'] }}</span>
                    <x-ui.badge variant="primary">
                        {{ number_format($item['active_tasks']) }} aktif
                    </x-ui.badge>
                </li>
            @endforeach
        </ul>
    @endif
</x-ui.card>
