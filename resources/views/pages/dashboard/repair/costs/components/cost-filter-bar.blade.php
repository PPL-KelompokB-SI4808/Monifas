
@props([
    'search' => '',
])

<form method="GET" action="{{ route('repair.costs.index') }}"
    class="flex flex-col gap-3 rounded-xl border border-border bg-background p-4 sm:flex-row sm:items-center">

    <div class="relative flex-1">
        <x-lucide-search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />

        <input
            type="text"
            name="search"
            value="{{ $search }}"
            placeholder="Cari nomor perbaikan atau nama vendor..."
            class="w-full rounded-lg border border-border bg-background py-2 pl-9 pr-3 text-xs text-foreground"
        >
    </div>

    <button
        type="submit"
        class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-primary-foreground hover:opacity-90"
    >
        <x-lucide-filter class="h-4 w-4" />
        Filter
    </button>

    <a
        href="{{ route('repair.costs.index') }}"
        class="rounded-lg border border-border px-4 py-2 text-center text-xs font-medium text-foreground hover:bg-secondary"
    >
        Reset
    </a>
</form>
