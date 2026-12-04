@props(['costs'])

<div class="overflow-hidden rounded-xl border border-border bg-background shadow-2xs">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-muted/50">
                <tr>
                    <th class="p-3 text-left">Perbaikan</th>
                    <th class="p-3 text-right">Material</th>
                    <th class="p-3 text-right">Jasa & Vendor</th>
                    <th class="p-3 text-right">Operasional</th>
                    <th class="p-3 text-right">Total Biaya</th>
                    <th class="p-3 text-left">Dicatat Oleh</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($costs as $cost)
                    <tr class="border-t border-border">
                        <td class="p-3">
                            <div class="font-medium">
                                Perbaikan #{{ $cost->repair_id }}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ $cost->repair?->facility?->name ?? 'Fasilitas tidak tersedia' }}
                            </div>
                        </td>

                        <td class="p-3 text-right">
                            Rp {{ number_format($cost->material_cost, 0, ',', '.') }}
                        </td>

                        <td class="p-3 text-right">
                            Rp {{ number_format($cost->vendor_service_cost, 0, ',', '.') }}
                        </td>

                        <td class="p-3 text-right">
                            Rp {{ number_format($cost->operational_cost, 0, ',', '.') }}
                        </td>

                        <td class="p-3 text-right font-semibold">
                            Rp {{ number_format($cost->total_cost, 0, ',', '.') }}
                        </td>

                        <td class="p-3">
                            {{ $cost->recorder?->name ?? '-' }}
                        </td>

                        <td class="p-3 text-center">
                            <a href="{{ route('repair.costs.edit', $cost) }}"
                               class="text-primary hover:underline">
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-6 text-center text-muted-foreground">
                            Belum ada data biaya perbaikan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>