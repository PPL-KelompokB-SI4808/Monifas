<x-layouts.dashboard title="Detail Fasilitas">
    <div class="mx-auto max-w-3xl space-y-5">
        <x-facility-facilities::page-header :title="$facility->name" :back="route('facility.facilities.index')">
            @can('update', $facility)
                <x-ui.button size="sm" :href="route('facility.facilities.edit', $facility)">
                    <x-lucide-pencil class="h-3.5 w-3.5" /> Ubah
                </x-ui.button>
            @endcan
        </x-facility-facilities::page-header>

        <x-ui.card class="p-6">
            <dl class="grid grid-cols-1 gap-5 text-sm text-foreground sm:grid-cols-2 [&_dt]:text-xs [&_dt]:text-muted-foreground [&_dd]:mt-1">
                <div><dt>Kode</dt><dd dusk="facility-show-code" class="font-mono font-semibold">{{ $facility->code }}</dd></div>
                <div><dt>Kategori</dt><dd>{{ $facility->category?->name ?? '—' }}</dd></div>
                <div><dt>Lokasi</dt><dd>{{ $facility->location?->name ?? '—' }}</dd></div>
                <div><dt>Gedung</dt><dd>{{ $facility->building?->name ?? '—' }}</dd></div>
                <div><dt>Ruangan</dt><dd>{{ $facility->room?->name ?? '—' }}</dd></div>
                <div><dt>Kondisi</dt><dd><x-facility-facilities::condition-badge :condition="$facility->condition" /></dd></div>
                <div><dt>Status</dt><dd>{{ $facility->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
                <div class="sm:col-span-2"><dt>Spesifikasi</dt><dd class="whitespace-pre-line">{{ $facility->specifications ?: '—' }}</dd></div>
            </dl>
        </x-ui.card>
    </div>
</x-layouts.dashboard>
