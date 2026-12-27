@props(['areaZones'])

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-border bg-background']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border text-left text-xs">
            <thead class="bg-secondary/50 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                <tr>
                    <th scope="col" class="px-4 py-3">Kode</th>
                    <th scope="col" class="px-4 py-3">Zona &amp; Koordinat Blok</th>
                    <th scope="col" class="px-4 py-3">Lokasi Induk</th>
                    <th scope="col" class="px-4 py-3">Jam Operasional</th>
                    <th scope="col" class="px-4 py-3">PIC Wilayah</th>
                    <th scope="col" class="px-4 py-3">Cakupan</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border bg-background">
                @forelse($areaZones as $zone)
                    <tr dusk="az-row-{{ $zone->id }}" class="transition-colors hover:bg-secondary/30">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-primary">
                            {{ $zone->code ?? '-' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-foreground">{{ $zone->name }}</div>
                            @if($zone->block_coordinates)
                                <div class="mt-0.5 font-mono text-[11px] text-muted-foreground">{{ $zone->block_coordinates }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($zone->location)
                                <a
                                    href="{{ route('location-and-category.locations.show', $zone->location) }}"
                                    class="inline-flex items-center gap-1 rounded-md border border-border bg-secondary/50 px-2 py-0.5 text-[11px] font-medium text-foreground hover:text-primary"
                                >
                                    <x-lucide-map-pin class="h-3 w-3 text-primary" />
                                    <span>{{ $zone->location->name }}</span>
                                </a>
                            @else
                                <span class="text-muted-foreground">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px] text-foreground">
                            @if($zone->operating_hours_start && $zone->operating_hours_end)
                                {{ substr($zone->operating_hours_start, 0, 5) }} - {{ substr($zone->operating_hours_end, 0, 5) }}
                            @else
                                <span class="text-muted-foreground">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-foreground">{{ $zone->pic_name ?: '-' }}</div>
                            @if($zone->pic_contact_phone)
                                <div class="mt-0.5 text-[11px] text-muted-foreground">{{ $zone->pic_contact_phone }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1 text-[11px] text-muted-foreground">
                                <x-lucide-building class="h-3 w-3" />
                                {{ $zone->buildings_count ?? $zone->buildings->count() }} Gedung
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if($zone->is_active)
                                <span class="inline-flex items-center gap-1 rounded-full border border-success/20 bg-success/10 px-2.5 py-0.5 text-[11px] font-medium text-success">
                                    <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                    <span>Aktif</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full border border-error/20 bg-error/10 px-2.5 py-0.5 text-[11px] font-medium text-error">
                                    <span class="h-1.5 w-1.5 rounded-full bg-error"></span>
                                    <span>Nonaktif</span>
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a
                                    href="{{ route('location-and-category.area-zones.show', $zone) }}"
                                    dusk="az-show-{{ $zone->id }}"
                                    class="inline-flex items-center gap-1 rounded-[6px] border border-border bg-background px-2 py-1 text-xs font-medium text-muted-foreground transition-all hover:bg-secondary hover:text-foreground"
                                    title="Lihat Detail"
                                >
                                    <x-lucide-eye class="h-3.5 w-3.5" />
                                    <span class="sr-only sm:not-sr-only">Detail</span>
                                </a>

                                @can(\App\Enums\Permission::LocationLocationsManage->value)
                                    <a
                                        href="{{ route('location-and-category.area-zones.edit', $zone) }}"
                                        dusk="az-edit-{{ $zone->id }}"
                                        class="inline-flex items-center gap-1 rounded-[6px] border border-border bg-background px-2 py-1 text-xs font-medium text-muted-foreground transition-all hover:bg-secondary hover:text-foreground"
                                        title="Ubah Zona"
                                    >
                                        <x-lucide-pencil class="h-3.5 w-3.5" />
                                        <span class="sr-only sm:not-sr-only">Ubah</span>
                                    </a>

                                    <form
                                        action="{{ route('location-and-category.area-zones.destroy', $zone) }}"
                                        method="POST"
                                        class="inline-block"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus atau menonaktifkan zona ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            dusk="az-delete-{{ $zone->id }}"
                                            class="inline-flex cursor-pointer items-center gap-1 rounded-[6px] border border-error/20 bg-error/10 px-2 py-1 text-xs font-medium text-error transition-all hover:bg-error/20"
                                            title="Hapus Zona"
                                        >
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                            <span class="sr-only sm:not-sr-only">Hapus</span>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-xs text-muted-foreground">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <x-lucide-map-pin-off class="h-8 w-8 text-muted-foreground/50" />
                                <p class="font-medium text-foreground">Belum ada data zona sub-kawasan ditemukan</p>
                                <p class="text-[11px] text-muted-foreground">Silakan sesuaikan filter pencarian atau tambahkan zona operasional baru.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($areaZones->hasPages())
        <div class="border-t border-border px-4 py-3">
            {{ $areaZones->links() }}
        </div>
    @endif
</div>
