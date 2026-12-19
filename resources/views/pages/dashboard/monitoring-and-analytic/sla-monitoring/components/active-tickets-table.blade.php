@props(['assignments' => collect()])

<x-ui.card class="p-5">
    <div class="border-b border-border pb-3">
        <h2 class="text-sm font-bold text-foreground sm:text-base">Status SLA Penugasan Aktif</h2>
        <p class="mt-1 text-xs text-muted-foreground">
            Tenggat penyelesaian dan sisa waktu untuk setiap penugasan aktif.
        </p>
    </div>

    @if ($assignments->isEmpty())
        <div class="flex flex-col items-center justify-center py-10 text-center">
            <x-lucide-clipboard-check class="h-8 w-8 text-muted-foreground" />
            <p class="mt-2 text-sm font-medium text-foreground" dusk="sla-active-empty">Tidak ada penugasan aktif</p>
            <p class="mt-1 text-xs text-muted-foreground">Penugasan aktif akan muncul di sini.</p>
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
                        <th scope="col" class="px-3 py-2.5 font-semibold">Sisa Waktu</th>
                        <th scope="col" class="py-2.5 pl-3 font-semibold">Status SLA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($assignments as $assignment)
                        @php
                            $ticketNumber = $assignment->report?->ticket_number ?? 'Pemeliharaan preventif';
                            $officerName = $assignment->officer?->user?->name ?? 'Petugas #'.$assignment->officer_id;
                            $priorityName = $assignment->report_id === null
                                ? 'Preventif'
                                : ($assignment->report?->priority?->name ?? '-');
                            $complianceStatus = $assignment->getAttribute('sla_compliance_status');
                            $badgeVariant = match ($complianceStatus->badgeVariant()) {
                                'warning' => 'warning',
                                'danger' => 'error',
                                'emerald' => 'success',
                                default => 'primary',
                            };
                            $remainingMinutes = (int) $assignment->getAttribute('remaining_minutes');
                            $displayMinutes = abs($remainingMinutes);
                        @endphp
                        <tr class="hover:bg-secondary/50" dusk="sla-active-assignment-{{ $assignment->id }}">
                            <td class="py-3 pr-3 font-medium text-foreground">{{ $ticketNumber }}</td>
                            <td class="px-3 py-3 text-foreground">{{ $officerName }}</td>
                            <td class="px-3 py-3 text-muted-foreground">{{ $priorityName }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-muted-foreground">
                                {{ $assignment->sla_resolution_due_at->format('d M Y, H:i') }}
                            </td>
                            <td
                                class="px-3 py-3 whitespace-nowrap font-medium {{ $remainingMinutes < 0 ? 'text-error' : 'text-foreground' }}"
                                dusk="sla-assignment-remaining-{{ $assignment->id }}"
                            >
                                @if ($remainingMinutes < 0)
                                    Terlambat {{ intdiv($displayMinutes, 60) }} jam {{ $displayMinutes % 60 }} menit
                                @elseif ($remainingMinutes === 0)
                                    Tenggat saat ini
                                @else
                                    {{ intdiv($remainingMinutes, 60) }} jam {{ $remainingMinutes % 60 }} menit
                                @endif
                            </td>
                            <td class="py-3 pl-3 whitespace-nowrap" dusk="sla-assignment-status-{{ $assignment->id }}">
                                <x-ui.badge :variant="$badgeVariant">{{ $complianceStatus->label() }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-ui.card>
