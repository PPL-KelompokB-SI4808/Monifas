@props(['evaluations' => collect()])

<x-ui.card class="p-5">
    <div class="border-b border-border pb-3">
        <h2 class="text-sm font-bold text-foreground sm:text-base">Evaluasi Kepatuhan SLA Petugas</h2>
        <p class="mt-1 text-xs text-muted-foreground">Peringkat berdasarkan compliance rate penyelesaian.</p>
    </div>

    @if ($evaluations->isEmpty())
        <div class="py-8 text-center text-sm text-muted-foreground">
            Belum ada evaluasi SLA untuk petugas.
        </div>
    @else
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs text-muted-foreground">
                        <th scope="col" class="py-2.5 pr-3 font-semibold">Petugas</th>
                        <th scope="col" class="px-3 py-2.5 text-right font-semibold">Total</th>
                        <th scope="col" class="px-3 py-2.5 text-right font-semibold">Tercapai</th>
                        <th scope="col" class="px-3 py-2.5 text-right font-semibold">Terlambat</th>
                        <th scope="col" class="px-3 py-2.5 text-right font-semibold">Rata-rata Keterlambatan</th>
                        <th scope="col" class="py-2.5 pl-3 text-right font-semibold">Compliance Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($evaluations as $item)
                        <tr class="hover:bg-secondary/50">
                            <td class="py-3 pr-3 font-medium text-foreground">{{ $item['officer_name'] }}</td>
                            <td class="px-3 py-3 text-right text-foreground">{{ number_format($item['total']) }}</td>
                            <td class="px-3 py-3 text-right text-success">{{ number_format($item['met']) }}</td>
                            <td class="px-3 py-3 text-right text-error">{{ number_format($item['breached']) }}</td>
                            <td class="px-3 py-3 text-right text-muted-foreground">
                                @if ($item['average_delay_minutes'] === null)
                                    —
                                @else
                                    {{ number_format($item['average_delay_minutes'], 1, ',', '.') }} menit
                                @endif
                            </td>
                            <td class="py-3 pl-3 text-right font-semibold text-foreground">
                                @if ($item['compliance_rate'] === null)
                                    —
                                @else
                                    {{ number_format($item['compliance_rate'], 1, ',', '.') }}%
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-ui.card>
