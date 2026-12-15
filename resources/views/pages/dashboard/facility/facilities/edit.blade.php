<x-layouts.dashboard title="Ubah Fasilitas">
    <div class="mx-auto max-w-3xl space-y-5">
        <x-facility-facilities::page-header title="Ubah Fasilitas" :back="route('facility.facilities.index')" />

        <x-ui.card class="p-6">
            <form action="{{ route('facility.facilities.update', $facility) }}" method="POST" dusk="facility-form" class="space-y-6">
                @csrf
                @method('PUT')
                <x-facility-facilities::facility-form :facility="$facility" :locations="$locations" :buildings="$buildings" :rooms="$rooms" :categories="$categories" />

                <div class="flex justify-end gap-2 border-t border-border pt-5">
                    <x-ui.button variant="outline" size="sm" :href="route('facility.facilities.index')">Batal</x-ui.button>
                    <x-ui.button type="submit" size="sm" dusk="facility-submit">
                        <x-lucide-save class="h-3.5 w-3.5" /> Simpan Perubahan
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.dashboard>
