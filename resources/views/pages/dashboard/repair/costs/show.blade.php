<x-layouts.dashboard title="Detail Biaya Perbaikan">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-foreground">
                Detail Biaya Perbaikan
            </h1>
            <p class="text-sm text-muted-foreground">
                Informasi rincian biaya perbaikan fasilitas.
            </p>
        </div>

        <x-ui.card class="space-y-4 p-6">
            <div>
                <p class="text-sm text-muted-foreground">Nomor Perbaikan</p>
                <p class="font-semibold">#{{ $repairCost->repair_id }}</p>
            </div>

            <div>
                <p class="text-sm text-muted-foreground">Biaya Material</p>
                <p class="font-semibold">
                    Rp {{ number_format($repairCost->material_cost, 0, ',', '.') }}
                </p>
            </div>

            <div>
                <p class="text-sm text-muted-foreground">Jasa & Vendor</p>
                <p class="font-semibold">
                    Rp {{ number_format($repairCost->vendor_service_cost, 0, ',', '.') }}
                </p>
            </div>

            <div>
                <p class="text-sm text-muted-foreground">Biaya Operasional</p>
                <p class="font-semibold">
                    Rp {{ number_format($repairCost->operational_cost, 0, ',', '.') }}
                </p>
            </div>

            <div>
                <p class="text-sm text-muted-foreground">Total Biaya</p>
                <p class="text-xl font-bold">
                    Rp {{ number_format($repairCost->total_cost, 0, ',', '.') }}
                </p>
            </div>

            <div>
                <p class="text-sm text-muted-foreground">Nama Vendor</p>
                <p>{{ $repairCost->vendor_name ?? '-' }}</p>
            </div>

            <div>
                <p class="text-sm text-muted-foreground">Referensi Invoice</p>
                <p>{{ $repairCost->invoice_reference ?? '-' }}</p>
            </div>

            <div>
                <p class="text-sm text-muted-foreground">Catatan</p>
                <p>{{ $repairCost->notes ?? '-' }}</p>
            </div>

            <a href="{{ route('repair.costs.index') }}"
               class="inline-block text-primary hover:underline">
                Kembali
            </a>
        </x-ui.card>
    </div>
</x-layouts.dashboard>