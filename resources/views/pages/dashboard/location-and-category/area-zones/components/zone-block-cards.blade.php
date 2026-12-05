@props(['areaZones', 'stats' => []])

<div {{ $attributes->merge(['class' => 'space-y-4']) }}>
    {{-- Ringkasan Cakupan Zona --}}
    @if(!empty($stats))
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-xl border border-border bg-background p-4">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-medium text-muted-foreground">Total Zona</span>
                    <x-lucide-map class="h-4 w-4 text-primary" />
                </div>
                <p class="mt-1.5 text-xl font-bold text-foreground">{{ $stats['total_zones'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-border bg-background p-4">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-medium text-muted-foreground">Zona Aktif</span>
                    <x-lucide-check-circle-2 class="h-4 w-4 text-success" />
                </div>
                <p class="mt-1.5 text-xl font-bold text-success">{{ $stats['active_zones'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-border bg-background p-4">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-medium text-muted-foreground">Zona Nonaktif</span>
                    <x-lucide-pause-circle class="h-4 w-4 text-error" />
                </div>
                <p class="mt-1.5 text-xl font-bold text-error">{{ $stats['inactive_zones'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-border bg-background p-4">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-medium text-muted-foreground">Gedung Tercakup</span>
                    <x-lucide-building class="h-4 w-4 text-primary" />
                </div>
                <p class="mt-1.5 text-xl font-bold text-foreground">{{ $stats['covered_buildings'] ?? 0 }}</p>
            </div>
        </div>
    @endif

    {{-- Grid Kartu Blok Zona --}}
    @if($areaZones->isNotEmpty())
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($areaZones as $zone)
                <div class="group flex flex-col justify-between rounded-xl border border-border bg-background p-4 transition-all hover:border-primary/40 hover:shadow-sm">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="inline-flex items-center rounded-md border border-border bg-secondary/60 px-2 py-0.5 font-mono text-[11px] font-semibold text-primary">
                                    {{ $zone->code ?? '-' }}
                                </span>
                                <h3 class="mt-1.5 text-sm font-semibold text-foreground line-clamp-1">
                                    {{ $zone->name }}
                                </h3>
                            </div>
                            @if($zone->is_active)
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full border border-success/20 bg-success/10 px-2 py-0.5 text-[11px] font-medium text-success">
                                    <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full border border-error/20 bg-error/10 px-2 py-0.5 text-[11px] font-medium text-error">
                                    <span class="h-1.5 w-1.5 rounded-full bg-error"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </div>

                        <div class="space-y-1.5 text-xs text-muted-foreground">
                            <div class="flex items-center gap-2">
                                <x-lucide-map-pin class="h-3.5 w-3.5 shrink-0 text-primary" />
                                <span class="truncate text-foreground">{{ $zone->location?->name ?? 'Belum terhubung lokasi' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-lucide-compass class="h-3.5 w-3.5 shrink-0" />
                                <span class="truncate font-mono text-[11px]">{{ $zone->block_coordinates ?: 'Koordinat belum diatur' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-lucide-clock class="h-3.5 w-3.5 shrink-0" />
                                <span>
                                    {{ $zone->operating_hours_start ? substr($zone->operating_hours_start, 0, 5) : '--:--' }}
                                    –
                                    {{ $zone->operating_hours_end ? substr($zone->operating_hours_end, 0, 5) : '--:--' }}
                                    WIB
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-lucide-user-check class="h-3.5 w-3.5 shrink-0" />
                                <span class="truncate">{{ $zone->pic_name ?: '-' }} ({{ $zone->pic_contact_phone ?: '-' }})</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-border pt-3 text-[11px]">
                        <span class="inline-flex items-center gap-1 text-muted-foreground">
                            <x-lucide-building class="h-3.5 w-3.5" />
                            {{ $zone->buildings_count ?? $zone->buildings->count() }} Gedung
                        </span>
                        <a
                            href="{{ route('location-and-category.area-zones.show', $zone) }}"
                            class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                        >
                            <span>Detail Cakupan</span>
                            <x-lucide-arrow-right class="h-3 w-3" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
