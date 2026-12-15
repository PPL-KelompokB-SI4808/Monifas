@props(['locations' => [], 'buildings' => [], 'categories' => []])

@php
    $fieldClass = 'h-9 w-full rounded-lg border border-border bg-background px-3 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10';
    $filterKeys = ['search', 'location_id', 'building_id', 'facility_category_id', 'condition', 'is_active'];
@endphp

<x-ui.card class="p-4">
    <form method="GET" action="{{ route('facility.facilities.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <input type="text" name="search" dusk="facility-filter-search" value="{{ request('search') }}" placeholder="Cari kode atau nama fasilitas…" aria-label="Cari fasilitas" class="{{ $fieldClass }}">

        <select name="location_id" dusk="facility-filter-location" aria-label="Filter lokasi" class="{{ $fieldClass }}">
            <option value="">Semua Lokasi</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected(request('location_id') == $location->id)>{{ $location->name }}</option>
            @endforeach
        </select>

        <select name="building_id" dusk="facility-filter-building" aria-label="Filter gedung" class="{{ $fieldClass }}">
            <option value="">Semua Gedung</option>
            @foreach ($buildings as $building)
                <option value="{{ $building->id }}" @selected(request('building_id') == $building->id)>{{ $building->name }}</option>
            @endforeach
        </select>

        <select name="facility_category_id" dusk="facility-filter-category" aria-label="Filter kategori" class="{{ $fieldClass }}">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('facility_category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>

        <select name="condition" dusk="facility-filter-condition" aria-label="Filter kondisi" class="{{ $fieldClass }}">
            <option value="">Semua Kondisi</option>
            @foreach (\App\Enums\FacilityCondition::cases() as $condition)
                <option value="{{ $condition->value }}" @selected(request('condition') === $condition->value)>{{ $condition->label() }}</option>
            @endforeach
        </select>

        <select name="is_active" dusk="facility-filter-status" aria-label="Filter status" class="{{ $fieldClass }}">
            <option value="">Semua Status</option>
            <option value="1" @selected(request('is_active') === '1')>Aktif</option>
            <option value="0" @selected(request('is_active') === '0')>Nonaktif</option>
        </select>

        <div class="flex items-center justify-end gap-2 sm:col-span-2 lg:col-span-3">
            @if (request()->anyFilled($filterKeys))
                <x-ui.button variant="outline" size="sm" :href="route('facility.facilities.index')" dusk="facility-filter-reset">
                    <x-lucide-rotate-ccw class="h-3.5 w-3.5" /> Reset
                </x-ui.button>
            @endif
            <x-ui.button type="submit" size="sm" dusk="facility-filter-submit">
                <x-lucide-filter class="h-3.5 w-3.5" /> Filter
            </x-ui.button>
        </div>
    </form>
</x-ui.card>
