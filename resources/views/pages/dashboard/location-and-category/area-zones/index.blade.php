<x-layouts.dashboard title="Manajemen Zona Sub-Kawasan & Cakupan Operasional">
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Zona Sub-Kawasan &amp; Cakupan Operasional</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">Kelola zona blok wilayah, jam operasional, PIC penanggung jawab, dan standar cakupan pemeliharaan.</p>
            </div>
            @can(\App\Enums\Permission::LocationLocationsManage->value)
                <a
                    href="{{ route('location-and-category.area-zones.create') }}"
                    dusk="az-create-btn"
                    class="inline-flex h-[38px] shrink-0 items-center gap-1.5 rounded-[6px] bg-primary px-4 text-sm font-medium text-primary-foreground transition-all hover:bg-primary-hover hover:-translate-y-px active:translate-y-0"
                >
                    <x-lucide-plus class="h-4 w-4" />
                    <span>Tambah Zona</span>
                </a>
            @endcan
        </div>

        {{-- Flash Messages --}}
        @if(session('success') || session('status'))
            <div dusk="az-flash-success" class="flex items-center gap-2.5 rounded-[8px] border border-success/20 bg-success/10 px-4 py-3 text-sm font-medium text-success">
                <x-lucide-check-circle-2 class="h-4 w-4 shrink-0" />
                <span>{{ session('success') ?? session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div dusk="az-errors" class="space-y-1 rounded-[8px] border border-error/20 bg-error/10 px-4 py-3 text-sm font-medium text-error">
                @foreach($errors->all() as $error)
                    <p class="flex items-center gap-2">
                        <x-lucide-alert-circle class="h-4 w-4 shrink-0" />
                        <span>{{ $error }}</span>
                    </p>
                @endforeach
            </div>
        @endif

        {{-- Filter Toolbar --}}
        <x-location-and-category-area-zones::area-zone-filter-bar
            :locations="$locations"
        />

        {{-- Kartu Blok Zona --}}
        <x-location-and-category-area-zones::zone-block-cards
            :areaZones="$areaZones"
            :stats="$stats"
        />

        {{-- Tabel Cakupan Operasional --}}
        <x-location-and-category-area-zones::coverage-table
            :areaZones="$areaZones"
        />

    </div>
</x-layouts.dashboard>
