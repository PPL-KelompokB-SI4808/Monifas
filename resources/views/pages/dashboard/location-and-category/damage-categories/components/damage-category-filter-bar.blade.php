@props(['severityHints' => []])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-border bg-background p-4']) }}>
    <form method="GET" action="{{ route('location-and-category.damage-categories.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
            {{-- Pencarian --}}
            <div class="relative flex-1">
                <x-lucide-search class="absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                <input
                    type="text"
                    name="search"
                    dusk="dc-filter-search"
                    value="{{ request('search') }}"
                    placeholder="Cari kode, nama kerusakan, tingkat urgensi, atau deskripsi..."
                    class="w-full rounded-[6px] border border-border bg-background py-2 pl-9 pr-3 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-[3px] focus:ring-[rgba(99,102,241,0.12)]"
                />
            </div>

            {{-- Filter Tingkat Urgensi --}}
            <div class="w-full sm:w-52">
                <select
                    name="severity_hint"
                    dusk="dc-filter-severity"
                    class="w-full rounded-[6px] border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-[3px] focus:ring-[rgba(99,102,241,0.12)]"
                >
                    <option value="">Semua Tingkat Urgensi</option>
                    @foreach($severityHints as $hint)
                        <option value="{{ $hint }}" @selected(request('severity_hint') === $hint)>
                            {{ $hint }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Status --}}
            <div class="w-full sm:w-40">
                <select
                    name="is_active"
                    dusk="dc-filter-status"
                    class="w-full rounded-[6px] border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-[3px] focus:ring-[rgba(99,102,241,0.12)]"
                >
                    <option value="">Semua Status</option>
                    <option value="1" @selected(request('is_active') === '1')>Aktif</option>
                    <option value="0" @selected(request('is_active') === '0')>Nonaktif</option>
                </select>
            </div>
        </div>

        {{-- Tombol Aksi --}}
        <div class="flex items-center gap-2">
            <button
                type="submit"
                dusk="dc-filter-submit"
                class="inline-flex items-center gap-1.5 rounded-[6px] bg-primary px-3.5 py-2 text-xs font-medium text-primary-foreground transition-all hover:bg-primary-hover hover:shadow-[0_4px_12px_rgba(99,102,241,0.35)] hover:-translate-y-px cursor-pointer"
            >
                <x-lucide-filter class="h-3.5 w-3.5" />
                <span>Filter</span>
            </button>

            @if(request()->hasAny(['search', 'severity_hint', 'is_active']))
                <a
                    href="{{ route('location-and-category.damage-categories.index') }}"
                    dusk="dc-filter-reset"
                    class="inline-flex items-center gap-1.5 rounded-[6px] border border-border bg-background px-3 py-2 text-xs font-medium text-muted-foreground transition-all hover:bg-secondary hover:text-foreground"
                >
                    <x-lucide-rotate-ccw class="h-3.5 w-3.5" />
                    <span>Reset</span>
                </a>
            @endif
        </div>
    </form>
</div>
