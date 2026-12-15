@props(['title', 'back' => null])

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex items-center gap-3">
        @if ($back)
            <x-ui.button variant="outline" size="sm" :href="$back" aria-label="Kembali">
                <x-lucide-arrow-left class="h-4 w-4" />
            </x-ui.button>
        @endif
        <div>
            <x-ui.eyebrow>Facility</x-ui.eyebrow>
            <h1 dusk="facility-page-title" class="mt-1 text-xl font-bold text-foreground">{{ $title }}</h1>
        </div>
    </div>
    {{ $slot }}
</div>
