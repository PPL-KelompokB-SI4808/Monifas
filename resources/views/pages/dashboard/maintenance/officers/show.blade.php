<x-layouts.dashboard title="Detail Petugas Pemeliharaan">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Detail Petugas</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">Profil dan riwayat penugasan pemeliharaan.</p>
            </div>
            <div class="flex gap-2">
                <x-ui.button href="{{ route('maintenance.officers.index') }}" variant="outline">
                    Kembali
                </x-ui.button>
                <x-ui.button href="{{ route('maintenance.officers.edit', $officer) }}">
                    Edit Petugas
                </x-ui.button>
            </div>
        </div>

        <x-ui.card class="space-y-5 p-5 sm:p-6">
            <div class="border-b border-border pb-3">
                <h2 class="text-sm font-semibold text-foreground">{{ $officer->user?->name ?? 'Pengguna #' . $officer->user_id }}</h2>
                <p class="mt-1 text-xs text-muted-foreground">{{ $officer->employee_code }}</p>
            </div>
            <dl class="grid gap-4 text-xs sm:grid-cols-2">
                <div>
                    <dt class="font-medium text-muted-foreground">Email</dt>
                    <dd class="mt-1 text-foreground">{{ $officer->user?->email ?? 'Tidak tersedia' }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-muted-foreground">Batas tugas aktif</dt>
                    <dd class="mt-1 text-foreground">{{ $officer->max_active_tasks }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-muted-foreground">Ketersediaan</dt>
                    <dd class="mt-1">
                        <x-ui.badge>{{ match ($officer->availability_status->value) {
                            'available' => 'Tersedia',
                            'busy' => 'Sibuk',
                            default => 'Tidak tersedia',
                        } }}</x-ui.badge>
                    </dd>
                </div>
                <div>
                    <dt class="font-medium text-muted-foreground">Status profil</dt>
                    <dd class="mt-1">
                        <x-ui.badge>{{ $officer->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="font-medium text-muted-foreground">Catatan spesialisasi</dt>
                    <dd class="mt-1 whitespace-pre-line text-foreground">{{ $officer->specialization_notes ?: 'Belum diisi' }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-maintenance-officers::officer-skill-badges :skills="$officer->skills->pluck('name')" />

        <x-ui.card class="space-y-4 p-5 sm:p-6">
            <div>
                <h2 class="text-sm font-semibold text-foreground">Wilayah Kerja</h2>
                <p class="mt-1 text-xs text-muted-foreground">Lokasi yang menjadi cakupan tugas petugas.</p>
            </div>
            @forelse ($officer->zones as $zone)
                <div class="border-l-2 border-border py-1 pl-3 text-xs text-foreground">
                    <p class="font-semibold">{{ $zone->name }}</p>
                    <p class="mt-1 text-[11px] text-muted-foreground">{{ $zone->region }}</p>
                </div>
            @empty
                <p class="rounded-lg border border-dashed border-border px-4 py-6 text-center text-xs text-muted-foreground">
                    Wilayah kerja belum ditentukan.
                </p>
            @endforelse
        </x-ui.card>

        <x-maintenance-officers::officer-history-list :history="$history" />
    </div>
</x-layouts.dashboard>
