<x-layouts.dashboard title="Catat Biaya Perbaikan">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-foreground">
                Catat Biaya Perbaikan
            </h1>
            <p class="text-sm text-muted-foreground">
                Masukkan rincian biaya perbaikan fasilitas.
            </p>
        </div>

        <x-repair-costs.cost-breakdown-form
            :repair="$repair"
        />
    </div>
</x-layouts.dashboard>