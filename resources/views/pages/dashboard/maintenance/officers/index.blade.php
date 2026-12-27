<x-layouts.dashboard title="Petugas Pemeliharaan">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-foreground">Petugas Pemeliharaan</h1>
            <p class="mt-0.5 text-xs text-muted-foreground">Kelola profil, kapasitas, dan ketersediaan petugas.</p>
        </div>

        @if (session('status'))
            <div class="flex items-center gap-2 rounded-xl border border-primary/20 bg-primary/10 px-4 py-3 text-xs font-medium text-primary">
                <x-lucide-check-circle-2 class="h-4 w-4 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="space-y-1 rounded-xl border border-border bg-secondary px-4 py-3 text-xs font-medium text-foreground">
                @foreach ($errors->all() as $error)
                    <p class="flex items-center gap-2">
                        <x-lucide-alert-circle class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ $error }}</span>
                    </p>
                @endforeach
            </div>
        @endif

        <x-ui.card class="p-4 sm:p-5">
            <form method="GET" action="{{ route('maintenance.officers.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <div>
                    <label for="skill_id" class="block text-xs font-medium text-foreground">Keahlian</label>
                    <select
                        name="skill_id"
                        id="skill_id"
                        dusk="officer-filter-skill"
                        class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="">Semua keahlian</option>
                        @foreach ($skills as $skill)
                            <option value="{{ $skill->id }}" @selected((string) ($filters['skill_id'] ?? '') === (string) $skill->id)>
                                {{ $skill->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="zone_id" class="block text-xs font-medium text-foreground">Wilayah kerja</label>
                    <select
                        name="zone_id"
                        id="zone_id"
                        dusk="officer-filter-zone"
                        class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="">Semua wilayah</option>
                        @foreach ($zones as $zone)
                            <option value="{{ $zone->id }}" @selected((string) ($filters['zone_id'] ?? '') === (string) $zone->id)>
                                {{ $zone->name }} ({{ $zone->region }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="availability_status" class="block text-xs font-medium text-foreground">Ketersediaan</label>
                    <select
                        name="availability_status"
                        id="availability_status"
                        dusk="officer-filter-availability"
                        class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\OfficerAvailability::cases() as $availability)
                            <option
                                value="{{ $availability->value }}"
                                @selected(($filters['availability_status'] ?? '') === $availability->value)
                            >
                                {{ match ($availability) {
                                    \App\Enums\OfficerAvailability::Available => 'Tersedia',
                                    \App\Enums\OfficerAvailability::Busy => 'Sibuk',
                                    \App\Enums\OfficerAvailability::Unavailable => 'Tidak tersedia',
                                } }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <x-ui.button type="submit" class="w-full" dusk="officer-filter-submit">Terapkan</x-ui.button>
                    <x-ui.button href="{{ route('maintenance.officers.index') }}" variant="outline" class="w-full" dusk="officer-filter-reset">
                        Reset
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-maintenance-officers::officer-directory-table :officers="$officers" />
    </div>
</x-layouts.dashboard>
