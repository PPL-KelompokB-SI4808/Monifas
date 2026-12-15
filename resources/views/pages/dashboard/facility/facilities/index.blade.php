<x-layouts.dashboard title="Manajemen Fasilitas">
    <div class="space-y-5">
        <x-facility-facilities::page-header title="Manajemen Fasilitas">
            @can('create', \App\Models\Facility::class)
                <x-ui.button size="sm" :href="route('facility.facilities.create')" dusk="facility-create">
                    <x-lucide-plus class="h-3.5 w-3.5" /> Tambah Fasilitas
                </x-ui.button>
            @endcan
        </x-facility-facilities::page-header>

        <x-facility-facilities::flash-message />
        <x-facility-facilities::facility-filter-bar :locations="$locations" :buildings="$buildings" :categories="$categories" />
        <x-facility-facilities::facility-table :facilities="$facilities" />
    </div>
</x-layouts.dashboard>
