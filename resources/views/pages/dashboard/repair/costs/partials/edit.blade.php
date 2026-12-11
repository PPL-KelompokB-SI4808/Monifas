<x-layouts.dashboard title="Edit Biaya Perbaikan">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-foreground">
                Edit Biaya Perbaikan
            </h1>
            <p class="text-sm text-muted-foreground">
                Perbarui rincian biaya perbaikan fasilitas.
            </p>
        </div>

        <x-repair-costs::cost-breakdown-form
            :repair="$repairCost->repair"
            :repair-cost="$repairCost"
        />
    </div>
</x-layouts.dashboard>