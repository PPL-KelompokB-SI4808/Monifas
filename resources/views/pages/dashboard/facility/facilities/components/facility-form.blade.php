@props(['facility' => null, 'locations' => [], 'buildings' => [], 'rooms' => [], 'categories' => []])

@php
    $fieldClass = 'mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10';
    $labelClass = 'block text-xs font-medium text-foreground';
    $errorClass = 'mt-1 text-xs text-error';
@endphp

{{-- Pilihan bertingkat: Lokasi → Gedung → Ruangan --}}
<div class="space-y-5"
     x-data="{
        locationId: @js((string) old('location_id', $facility?->location_id)),
        buildingId: @js((string) old('building_id', $facility?->building_id)),
        roomId: @js((string) old('room_id', $facility?->room_id)),
        buildings: @js($buildings),
        rooms: @js($rooms),
     }">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div>
            <label for="location_id" class="{{ $labelClass }}">Lokasi <span class="text-error">*</span></label>
            <select name="location_id" id="location_id" dusk="facility-location" required x-model="locationId" @change="buildingId = ''; roomId = ''" class="{{ $fieldClass }}">
                <option value="">Pilih lokasi…</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected(old('location_id', $facility?->location_id) == $location->id)>{{ $location->name }}</option>
                @endforeach
            </select>
            @error('location_id') <p dusk="facility-error-location_id" class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="building_id" class="{{ $labelClass }}">Gedung <span class="text-error">*</span></label>
            <select name="building_id" id="building_id" dusk="facility-building" required @change="buildingId = $event.target.value; roomId = ''" class="{{ $fieldClass }}">
                <option value="">Pilih gedung…</option>
                <template x-for="building in buildings.filter(b => String(b.location_id) === locationId)" :key="building.id">
                    <option :value="building.id" :selected="String(building.id) === buildingId" x-text="building.name"></option>
                </template>
            </select>
            @error('building_id') <p dusk="facility-error-building_id" class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="room_id" class="{{ $labelClass }}">Ruangan <span class="font-normal text-muted-foreground">(opsional)</span></label>
            <select name="room_id" id="room_id" dusk="facility-room" @change="roomId = $event.target.value" class="{{ $fieldClass }}">
                <option value="">Tanpa ruangan</option>
                <template x-for="room in rooms.filter(r => String(r.building_id) === buildingId)" :key="room.id">
                    <option :value="room.id" :selected="String(room.id) === roomId" x-text="room.name"></option>
                </template>
            </select>
            @error('room_id') <p dusk="facility-error-room_id" class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="code" class="{{ $labelClass }}">Kode Fasilitas <span class="text-error">*</span></label>
            <input type="text" name="code" id="code" dusk="facility-code" required maxlength="40" value="{{ old('code', $facility?->code) }}" placeholder="Contoh: FAC-HVAC-001" class="{{ $fieldClass }} font-mono">
            @error('code') <p dusk="facility-error-code" class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="name" class="{{ $labelClass }}">Nama Fasilitas <span class="text-error">*</span></label>
            <input type="text" name="name" id="name" dusk="facility-name" required maxlength="150" value="{{ old('name', $facility?->name) }}" placeholder="Contoh: AC Split Ruang A-101" class="{{ $fieldClass }}">
            @error('name') <p dusk="facility-error-name" class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="facility_category_id" class="{{ $labelClass }}">Kategori <span class="text-error">*</span></label>
            <select name="facility_category_id" id="facility_category_id" dusk="facility-category" required class="{{ $fieldClass }}">
                <option value="">Pilih kategori…</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('facility_category_id', $facility?->facility_category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('facility_category_id') <p dusk="facility-error-category" class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="condition" class="{{ $labelClass }}">Kondisi <span class="text-error">*</span></label>
            <select name="condition" id="condition" dusk="facility-condition" required class="{{ $fieldClass }}">
                @foreach (\App\Enums\FacilityCondition::cases() as $condition)
                    <option value="{{ $condition->value }}" @selected(old('condition', $facility?->condition?->value ?? 'good') === $condition->value)>{{ $condition->label() }}</option>
                @endforeach
            </select>
            @error('condition') <p dusk="facility-error-condition" class="{{ $errorClass }}">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="specifications" class="{{ $labelClass }}">Spesifikasi <span class="font-normal text-muted-foreground">(opsional)</span></label>
        <textarea name="specifications" id="specifications" dusk="facility-specifications" rows="3" class="{{ $fieldClass }} resize-none">{{ old('specifications', $facility?->specifications) }}</textarea>
        @error('specifications') <p dusk="facility-error-specifications" class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div class="flex items-center gap-2.5">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" id="is_active" dusk="facility-is-active" value="1" @checked(old('is_active', $facility?->is_active ?? true)) class="h-4 w-4 rounded border-border text-primary focus:ring-ring">
        <label for="is_active" class="cursor-pointer select-none text-xs font-medium text-foreground">Fasilitas aktif digunakan</label>
    </div>
</div>
