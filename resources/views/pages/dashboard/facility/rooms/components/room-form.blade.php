@props(['room' => null, 'buildings' => []])

@php
    $inputClass = 'h-9 w-full rounded-lg border border-border bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 transition-colors';
    $selectClass = 'h-9 w-full rounded-lg border border-border bg-background px-3 text-sm text-foreground focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 transition-colors';
    $labelClass  = 'block text-xs font-medium text-foreground';
    $errorClass  = 'mt-1 text-xs text-red-600';

    $functionTypes = [
        'Ruang Kelas', 'Laboratorium', 'Perpustakaan', 'Aula', 'Kantor',
        'Ruang Rapat', 'Gudang', 'Toilet', 'Mushola', 'Kantin', 'Umum',
    ];
@endphp

<div class="space-y-5">
    {{-- Gedung --}}
    <div>
        <label for="building_id" class="{{ $labelClass }}">
            Gedung <span class="text-red-500">*</span>
        </label>
        <select name="building_id" id="building_id" required class="mt-1.5 {{ $selectClass }}">
            <option value="">Pilih gedung…</option>
            @foreach ($buildings as $building)
                <option value="{{ $building->id }}"
                    @selected(old('building_id', $room?->building_id) == $building->id)>
                    {{ $building->name }}
                    @if($building->location)
                        — {{ $building->location->name }}
                    @endif
                </option>
            @endforeach
        </select>
        @error('building_id')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        {{-- Kode --}}
        <div>
            <label for="code" class="{{ $labelClass }}">
                Kode Ruangan <span class="text-red-500">*</span>
            </label>
            <input type="text" name="code" id="code"
                value="{{ old('code', $room?->code) }}"
                required maxlength="30" placeholder="Contoh: RM-101"
                class="mt-1.5 {{ $inputClass }} font-mono" />
            @error('code')
                <p class="{{ $errorClass }}">{{ $message }}</p>
            @enderror
        </div>

        {{-- Nama --}}
        <div>
            <label for="name" class="{{ $labelClass }}">
                Nama Ruangan <span class="text-red-500">*</span>
            </label>
            <input type="text" name="name" id="name"
                value="{{ old('name', $room?->name) }}"
                required maxlength="150" placeholder="Contoh: Ruang Kuliah A"
                class="mt-1.5 {{ $inputClass }}" />
            @error('name')
                <p class="{{ $errorClass }}">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        {{-- Nomor Lantai --}}
        <div>
            <label for="floor" class="{{ $labelClass }}">
                Nomor Lantai <span class="text-red-500">*</span>
            </label>
            <input type="number" name="floor" id="floor"
                value="{{ old('floor', $room?->floor ?? 1) }}"
                required min="1"
                class="mt-1.5 {{ $inputClass }}" />
            @error('floor')
                <p class="{{ $errorClass }}">{{ $message }}</p>
            @enderror
        </div>

        {{-- Kapasitas --}}
        <div>
            <label for="capacity" class="{{ $labelClass }}">
                Kapasitas
                <span class="ml-1 font-normal text-muted-foreground">(opsional)</span>
            </label>
            <input type="number" name="capacity" id="capacity"
                value="{{ old('capacity', $room?->capacity) }}"
                min="1" placeholder="Jumlah orang"
                class="mt-1.5 {{ $inputClass }}" />
            @error('capacity')
                <p class="{{ $errorClass }}">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Jenis Fungsi --}}
    <div>
        <label for="function_type" class="{{ $labelClass }}">
            Jenis Fungsi <span class="text-red-500">*</span>
        </label>
        <select name="function_type" id="function_type" required class="mt-1.5 {{ $selectClass }}">
            <option value="">Pilih jenis fungsi…</option>
            @foreach ($functionTypes as $type)
                <option value="{{ $type }}" @selected(old('function_type', $room?->function_type) === $type)>
                    {{ $type }}
                </option>
            @endforeach
        </select>
        @error('function_type')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
    </div>

    {{-- Deskripsi --}}
    <div>
        <label for="description" class="{{ $labelClass }}">
            Deskripsi
            <span class="ml-1 font-normal text-muted-foreground">(opsional)</span>
        </label>
        <textarea name="description" id="description" rows="3"
            placeholder="Keterangan kondisi atau peruntukan ruangan…"
            class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 transition-colors resize-none"
        >{{ old('description', $room?->description) }}</textarea>
        @error('description')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
    </div>

    {{-- Status --}}
    <div class="flex items-center gap-2.5 pt-1">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" id="is_active" value="1"
            @checked(old('is_active', $room?->is_active ?? true))
            class="h-4 w-4 rounded border-border text-primary focus:ring-ring" />
        <label for="is_active" class="cursor-pointer select-none text-xs font-medium text-foreground">
            Ruangan aktif dan dapat digunakan
        </label>
    </div>
</div>
