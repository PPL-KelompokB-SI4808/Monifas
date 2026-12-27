@props(['breachLogs'])

<x-ui.card class="p-5">
    <div class="border-b border-border pb-3">
        <h2 class="text-sm font-bold text-foreground sm:text-base">Riwayat Pelanggaran SLA</h2>
        <p class="mt-1 text-xs text-muted-foreground">Log penugasan yang melewati tenggat penyelesaian.</p>
    </div>

    @if ($breachLogs->isEmpty())
        <div class="flex flex-col items-center justify-center py-10 text-center">
            <x-lucide-shield-check class="h-8 w-8 text-muted-foreground" />
            <p class="mt-2 text-sm font-medium text-foreground" dusk="sla-breach-empty">Belum ada pelanggaran SLA</p>
            <p class="mt-1 text-xs text-muted-foreground">Log pelanggaran yang tercatat akan muncul di sini.</p>
        </div>
    @else
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs text-muted-foreground">
                        <th scope="col" class="py-2.5 pr-3 font-semibold">Nomor Tiket</th>
                        <th scope="col" class="px-3 py-2.5 font-semibold">Petugas</th>
                        <th scope="col" class="px-3 py-2.5 font-semibold">Prioritas</th>
                        <th scope="col" class="px-3 py-2.5 font-semibold">Tenggat</th>
                        <th scope="col" class="px-3 py-2.5 font-semibold">Diselesaikan</th>
                        <th scope="col" class="px-3 py-2.5 font-semibold">Pelanggaran Dicatat</th>
                        <th scope="col" class="py-2.5 pl-3 text-right font-semibold">Keterlambatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($breachLogs as $log)
                        @php
                            $delayMinutes = (int) $log->delay_minutes;
                        @endphp
                        <tr class="hover:bg-secondary/50" dusk="sla-breach-log-{{ $log->id }}">
                            <td class="py-3 pr-3 font-medium text-foreground">
                                {{ $log->report?->ticket_number ?? 'Pemeliharaan preventif' }}
                            </td>
                            <td class="px-3 py-3 text-foreground">
                                {{ $log->officer?->user?->name ?? 'Petugas #'.$log->officer_id }}
                            </td>
                            <td class="px-3 py-3 text-muted-foreground">{{ ucfirst($log->priority_level) }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-muted-foreground">
                                {{ $log->due_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap text-muted-foreground">
                                {{ $log->resolved_at?->format('d M Y, H:i') ?? '-' }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap text-muted-foreground">
                                {{ $log->breach_logged_at?->format('d M Y, H:i') ?? '-' }}
                            </td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap font-medium text-error" dusk="sla-breach-delay-{{ $log->assignment_id }}">
                                {{ intdiv($delayMinutes, 60) }} jam {{ $delayMinutes % 60 }} menit
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 border-t border-border pt-3">
            {{ $breachLogs->links() }}
        </div>
    @endif
</x-ui.card>
