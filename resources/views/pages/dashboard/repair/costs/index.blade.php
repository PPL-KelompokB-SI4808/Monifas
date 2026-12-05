
<x-layouts.dashboard title="Biaya Perbaikan">
    <div class="space-y-6 p-6">

        {{-- Header Halaman --}}
        <div>
            <h1 class="text-2xl font-bold text-foreground">
                Evaluasi Biaya Perbaikan
            </h1>

            <p class="text-sm text-muted-foreground">
                Pencatatan, kalkulasi, dan rekapitulasi biaya perbaikan fasilitas.
            </p>
        </div>

        {{-- Ringkasan Biaya --}}
        <x-repair-costs::cost-recap-summary-cards
            :grand-total="$grandTotal"
            :component-recap="$componentRecap"
            :total-repairs="$totalRepairs"
        />

        {{-- Filter Biaya --}}
        <x-repair-costs::cost-filter-bar />

        {{-- Tabel Evaluasi Biaya --}}
        <x-repair-costs::cost-evaluation-table
            :costs="$costs"
        />

        {{-- Rekapitulasi Biaya Berdasarkan Gedung --}}
        <div class="space-y-4">

            <h2 class="text-lg font-semibold text-foreground">
                Rekapitulasi Biaya Berdasarkan Gedung
            </h2>

            <div class="overflow-x-auto rounded-xl border border-border bg-background">
                <table class="w-full text-sm">

                    <thead class="bg-muted">
                        <tr>
                            <th class="p-3 text-left">
                                Nama Gedung
                            </th>

                            <th class="p-3 text-right">
                                Material
                            </th>

                            <th class="p-3 text-right">
                                Jasa & Vendor
                            </th>

                            <th class="p-3 text-right">
                                Operasional
                            </th>

                            <th class="p-3 text-right">
                                Total Biaya
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($buildingRecap as $building)
                            <tr class="border-t border-border">

                                <td class="p-3">
                                    {{ $building->building_name }}
                                </td>

                                <td class="p-3 text-right">
                                    Rp {{ number_format($building->material_cost, 0, ',', '.') }}
                                </td>

                                <td class="p-3 text-right">
                                    Rp {{ number_format($building->vendor_service_cost, 0, ',', '.') }}
                                </td>

                                <td class="p-3 text-right">
                                    Rp {{ number_format($building->operational_cost, 0, ',', '.') }}
                                </td>

                                <td class="p-3 text-right font-semibold">
                                    Rp {{ number_format($building->total_cost, 0, ',', '.') }}
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="5"
                                    class="p-6 text-center text-muted-foreground"
                                >
                                    Belum ada data rekapitulasi biaya berdasarkan gedung.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>
        </div>

    </div>
</x-layouts.dashboard>