@props(['areaZone' => null, 'locations' => []])

<div {{ $attributes->merge(['class' => 'space-y-5']) }}>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        {{-- Lokasi Induk --}}
        <div class="sm:col-span-2">
            <label for="location_id" class="block text-xs font-medium text-foreground">
                Lokasi Kawasan Induk <span class="text-error">*</span>
            </label>
            <select
                name="location_id"
                id="location_id"
                dusk="az-location"
                required
                class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
            >
                <option value="">Pilih Lokasi Kawasan...</option>
                @foreach($locations as $location)
                    <option value="{{ $location->id }}" @selected(old('location_id', $areaZone?->location_id) == $location->id)>
                        {{ $location->name }} ({{ $location->code }})
                    </option>
                @endforeach
            </select>
            @error('location_id')
                <p dusk="az-error-location_id" class="mt-1 text-xs text-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Kode Zona --}}
        <div>
            <label for="code" class="block text-xs font-medium text-foreground">
                Kode Zona <span class="text-error">*</span>
            </label>
            <input
                type="text"
                name="code"
                id="code"
                dusk="az-code"
                required
                maxlength="30"
                value="{{ old('code', $areaZone?->code) }}"
                placeholder="Contoh: ZONE-UTARA-01"
                class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 font-mono text-xs uppercase text-foreground placeholder:normal-case placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
            />
            @error('code')
                <p dusk="az-error-code" class="mt-1 text-xs text-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Nama Zona --}}
        <div>
            <label for="name" class="block text-xs font-medium text-foreground">
                Nama Zona Sub-Kawasan <span class="text-error">*</span>
            </label>
            <input
                type="text"
                name="name"
                id="name"
                dusk="az-name"
                required
                maxlength="150"
                value="{{ old('name', $areaZone?->name) }}"
                placeholder="Contoh: Zona Akademik Utara"
                class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
            />
            @error('name')
                <p dusk="az-error-name" class="mt-1 text-xs text-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Koordinat Blok --}}
    <div>
        <label for="block_coordinates" class="block text-xs font-medium text-foreground">
            Koordinat / Batas Blok <span class="text-xs text-muted-foreground">(Opsional)</span>
        </label>
        <input
            type="text"
            name="block_coordinates"
            id="block_coordinates"
            dusk="az-block-coordinates"
            maxlength="255"
            value="{{ old('block_coordinates', $areaZone?->block_coordinates) }}"
            placeholder="Contoh: -6.973007, 107.630348 atau Blok A1 - A4"
            class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 font-mono text-xs text-foreground placeholder:font-sans placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
        />
        @error('block_coordinates')
            <p class="mt-1 text-xs text-error">{{ $message }}</p>
        @enderror
    </div>

    {{-- Jam Operasional --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="operating_hours_start" class="block text-xs font-medium text-foreground">
                Jam Mulai Operasional <span class="text-error">*</span>
            </label>
            <input
                type="time"
                name="operating_hours_start"
                id="operating_hours_start"
                dusk="az-hours-start"
                required
                value="{{ old('operating_hours_start', $areaZone?->operating_hours_start ? substr($areaZone->operating_hours_start, 0, 5) : '08:00') }}"
                class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 font-mono text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
            />
            @error('operating_hours_start')
                <p class="mt-1 text-xs text-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="operating_hours_end" class="block text-xs font-medium text-foreground">
                Jam Selesai Operasional <span class="text-error">*</span>
            </label>
            <input
                type="time"
                name="operating_hours_end"
                id="operating_hours_end"
                dusk="az-hours-end"
                required
                value="{{ old('operating_hours_end', $areaZone?->operating_hours_end ? substr($areaZone->operating_hours_end, 0, 5) : '17:00') }}"
                class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 font-mono text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
            />
            @error('operating_hours_end')
                <p dusk="az-error-operating_hours_end" class="mt-1 text-xs text-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- PIC Wilayah --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="pic_name" class="block text-xs font-medium text-foreground">
                Nama PIC Zona <span class="text-error">*</span>
            </label>
            <input
                type="text"
                name="pic_name"
                id="pic_name"
                dusk="az-pic-name"
                required
                maxlength="150"
                value="{{ old('pic_name', $areaZone?->pic_name) }}"
                placeholder="Contoh: Budi Santoso"
                class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
            />
            @error('pic_name')
                <p class="mt-1 text-xs text-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="pic_contact_phone" class="block text-xs font-medium text-foreground">
                Nomor Telepon PIC <span class="text-error">*</span>
            </label>
            <input
                type="text"
                name="pic_contact_phone"
                id="pic_contact_phone"
                dusk="az-pic-phone"
                required
                maxlength="30"
                value="{{ old('pic_contact_phone', $areaZone?->pic_contact_phone) }}"
                placeholder="Contoh: 081234567890"
                class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 font-mono text-xs text-foreground placeholder:font-sans placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
            />
            @error('pic_contact_phone')
                <p class="mt-1 text-xs text-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Catatan Cakupan Operasional --}}
    <div>
        <label for="coverage_notes" class="block text-xs font-medium text-foreground">
            Standar &amp; Catatan Cakupan Operasional <span class="text-xs text-muted-foreground">(Opsional)</span>
        </label>
        <textarea
            name="coverage_notes"
            id="coverage_notes"
            dusk="az-coverage-notes"
            rows="3"
            placeholder="Jelaskan standar SLA patroli, cakupan area pengawasan, atau catatan operasional khusus..."
            class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
        >{{ old('coverage_notes', $areaZone?->coverage_notes) }}</textarea>
        @error('coverage_notes')
            <p class="mt-1 text-xs text-error">{{ $message }}</p>
        @enderror
    </div>

    {{-- Deskripsi Tambahan --}}
    <div>
        <label for="description" class="block text-xs font-medium text-foreground">
            Deskripsi Zona <span class="text-xs text-muted-foreground">(Opsional)</span>
        </label>
        <textarea
            name="description"
            id="description"
            dusk="az-description"
            rows="2"
            placeholder="Deskripsi singkat mengenai fungsi zona sub-kawasan..."
            class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
        >{{ old('description', $areaZone?->description) }}</textarea>
        @error('description')
            <p class="mt-1 text-xs text-error">{{ $message }}</p>
        @enderror
    </div>

    {{-- Status Keaktifan --}}
    <div class="rounded-lg border border-border bg-secondary/30 p-3.5">
        <label class="flex cursor-pointer items-center gap-2.5">
            <input
                type="checkbox"
                name="is_active"
                dusk="az-is-active"
                value="1"
                @checked(old('is_active', $areaZone ? $areaZone->is_active : true))
                class="h-4 w-4 rounded border-border text-primary focus:ring-ring"
            />
            <div>
                <span class="text-xs font-medium text-foreground">Zona Operasional Aktif</span>
                <p class="text-[11px] text-muted-foreground">Zona yang aktif dapat ditugaskan ke petugas pemeliharaan dan dikaitkan dengan gedung.</p>
            </div>
        </label>
        @error('is_active')
            <p class="mt-1 text-xs text-error">{{ $message }}</p>
        @enderror
    </div>
</div>
