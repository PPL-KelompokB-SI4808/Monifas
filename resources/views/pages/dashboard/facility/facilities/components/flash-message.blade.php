@if (session('success'))
    <div dusk="facility-flash-success" class="flex items-center gap-2.5 rounded-xl border border-success/20 bg-success/10 px-4 py-3 text-xs font-medium text-success">
        <x-lucide-check-circle-2 class="h-4 w-4 shrink-0" />
        {{ session('success') }}
    </div>
@endif
