<x-layouts.dashboard title="Detail Zona Sub-Kawasan">
    <div class="mx-auto max-w-4xl space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('location-and-category.area-zones.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-[6px] border border-border bg-background px-3 py-1.5 text-xs font-medium text-muted-foreground transition-all hover:bg-secondary hover:text-foreground hover:-translate-y-px"
                >
                    <x-lucide-arrow-left class="h-3.5 w-3.5" />
                    <span>Kembali</span>
                </a>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-foreground">{{ $areaZone->name }}</h1>
                    <p class="mt-0.5 text-xs text-muted-foreground">Kode: <span class="font-mono font-semibold text-primary">{{ $areaZone->code ?? '-' }}</span></p>
                </div>
            </div>

            @can(\App\Enums\Permission::LocationLocationsManage->value)
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('location-and-category.area-zones.edit', $areaZone) }}"
                        class="inline-flex h-[38px] items-center gap-1.5 rounded-[6px] bg-primary px-4 text-sm font-medium text-primary-foreground transition-all hover:bg-primary-hover hover:-translate-y-px active:translate-y-0"
                    >
                        <x-lucide-pencil class="h-3.5 w-3.5" />
                        <span>Ubah Zona</span>
                    </a>
                    <form
                        action="{{ route('location-and-category.area-zones.destroy', $areaZone) }}"
                        method="POST"
                        class="inline-block"
                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus atau menonaktifkan zona ini?')"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex h-[38px] cursor-pointer items-center gap-1.5 rounded-[6px] border border-error/20 bg-error/10 px-4 text-sm font-medium text-error transition-all hover:bg-error/20 hover:-translate-y-px"
                        >
                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            @endcan
        </div>

        {{-- Detail Card --}}
        <div class="space-y-6 rounded-xl border border-border bg-background p-6">
            <div class="border-b border-border pb-3">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
                    <x-lucide-map class="h-4 w-4 text-primary" />
                    <span>Spesifikasi Zona &amp; Cakupan Operasional</span>
                </h3>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <span class="text-xs font-medium text-muted-foreground">Kode Zona</span>
                    <p class="mt-1 font-mono text-sm font-semibold text-primary">{{ $areaZone->code ?? '-' }}</p>
                </div>

                <div>
                    <span class="text-xs font-medium text-muted-foreground">Nama Zona</span>
                    <p class="mt-1 text-sm font-semibold text-foreground">{{ $areaZone->name }}</p>
                </div>

                <div>
                    <span class="text-xs font-medium text-muted-foreground">Lokasi Kawasan Induk</span>
                    <div class="mt-1">
                        @if($areaZone->location)
                            <a href="{{ route('location-and-category.locations.show', $areaZone->location) }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline">
                                <x-lucide-map-pin class="h-3.5 w-3.5" />
                                <span>{{ $areaZone->location->name }} ({{ $areaZone->location->code }})</span>
                            </a>
                        @else
                            <span class="text-xs text-muted-foreground">-</span>
                        @endif
                    </div>
                </div>

                <div>
                    <span class="text-xs font-medium text-muted-foreground">Koordinat / Batas Blok</span>
                    <p class="mt-1 font-mono text-xs text-foreground">{{ $areaZone->block_coordinates ?: '-' }}</p>
                </div>

                <div>
                    <span class="text-xs font-medium text-muted-foreground">Jam Operasional</span>
                    <p class="mt-1 font-mono text-xs text-foreground">
                        @if($areaZone->operating_hours_start && $areaZone->operating_hours_end)
                            {{ substr($areaZone->operating_hours_start, 0, 5) }} - {{ substr($areaZone->operating_hours_end, 0, 5) }} WIB
                        @else
                            -
                        @endif
                    </p>
                </div>

                <div>
                    <span class="text-xs font-medium text-muted-foreground">PIC Penanggung Jawab</span>
                    <p class="mt-1 text-xs text-foreground">
                        {{ $areaZone->pic_name ?: '-' }}
                        @if($areaZone->pic_contact_phone)
                            <span class="font-mono text-muted-foreground">({{ $areaZone->pic_contact_phone }})</span>
                        @endif
                    </p>
                </div>

                <div>
                    <span class="text-xs font-medium text-muted-foreground">Status Keaktifan</span>
                    <div class="mt-1">
                        @if($areaZone->is_active)
                            <span class="inline-flex items-center gap-1 rounded-full border border-success/20 bg-success/10 px-2.5 py-0.5 text-xs font-medium text-success">
                                <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                Zona Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full border border-error/20 bg-error/10 px-2.5 py-0.5 text-xs font-medium text-error">
                                <span class="h-1.5 w-1.5 rounded-full bg-error"></span>
                                Zona Nonaktif
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <span class="text-xs font-medium text-muted-foreground">Dibuat Pada</span>
                    <p class="mt-1 text-xs text-foreground">{{ $areaZone->created_at?->format('d M Y, H:i') ?? '-' }}</p>
                </div>
            </div>

            @if($areaZone->coverage_notes)
                <div>
                    <span class="text-xs font-medium text-muted-foreground">Standar &amp; Catatan Cakupan Operasional</span>
                    <p class="mt-1 rounded-[8px] border border-border bg-secondary/40 p-3 text-xs leading-relaxed text-foreground">{{ $areaZone->coverage_notes }}</p>
                </div>
            @endif

            @if($areaZone->description)
                <div>
                    <span class="text-xs font-medium text-muted-foreground">Deskripsi Zona</span>
                    <p class="mt-1 text-xs leading-relaxed text-foreground">{{ $areaZone->description }}</p>
                </div>
            @endif
        </div>

        {{-- Gedung di Zona Ini --}}
        <div class="space-y-3 rounded-xl border border-border bg-background p-5">
            <div class="flex items-center justify-between border-b border-border pb-2">
                <h4 class="flex items-center gap-2 text-xs font-semibold text-foreground">
                    <x-lucide-building class="h-4 w-4 text-primary" />
                    <span>Gedung dalam Cakupan Zona ({{ $areaZone->buildings->count() }})</span>
                </h4>
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                @forelse($areaZone->buildings as $bld)
                    <div class="flex items-center justify-between rounded-[8px] border border-border bg-secondary/20 p-2.5 text-xs">
                        <div>
                            <span class="font-medium text-foreground">{{ $bld->name }}</span>
                            <span class="block font-mono text-[11px] text-muted-foreground">{{ $bld->code }}</span>
                        </div>
                        <span class="text-[11px] text-muted-foreground">{{ $bld->total_floors }} Lantai</span>
                    </div>
                @empty
                    <p class="col-span-full py-2 text-center text-xs text-muted-foreground">Belum ada gedung yang terhubung ke zona ini.</p>
                @endforelse
            </div>
        </div>

    </div>
</x-layouts.dashboard>
