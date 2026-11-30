<x-layouts.dashboard title="Tugas Saya">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-foreground">Tugas Saya</h1>
            <p class="mt-0.5 text-xs text-muted-foreground">Lihat dan tindak lanjuti penugasan pemeliharaan Anda.</p>
        </div>

        <x-assignments::assignment-flash-messages />

        <x-ui.card class="p-4 sm:p-5">
            <form
                method="GET"
                action="{{ route('maintenance.assignments.my-tasks.index') }}"
                class="grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-end"
            >
                <div>
                    <label for="status" class="block text-xs font-medium text-foreground">Status penugasan</label>
                    <select
                        name="status"
                        id="status"
                        class="mt-1.5 w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-ui.button type="submit" class="w-full sm:w-auto">
                    <x-lucide-filter class="h-4 w-4" />
                    Terapkan
                </x-ui.button>
                <x-ui.button href="{{ route('maintenance.assignments.my-tasks.index') }}" variant="outline" class="w-full sm:w-auto">
                    Reset
                </x-ui.button>
            </form>
        </x-ui.card>

        @if ($tasks->isEmpty())
            <x-ui.card class="flex flex-col items-center px-4 py-12 text-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-secondary text-muted-foreground">
                    <x-lucide-clipboard-list class="h-6 w-6" />
                </span>
                <h2 class="mt-3 text-sm font-semibold text-foreground">Belum ada tugas</h2>
                <p class="mt-1 max-w-sm text-xs text-muted-foreground">Tidak ada penugasan yang cocok dengan filter saat ini.</p>
            </x-ui.card>
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($tasks as $assignment)
                    <x-assignments::technician-task-card :assignment="$assignment" />
                @endforeach
            </div>

            @if ($tasks->hasPages())
                <div class="border-t border-border px-4 py-3 sm:px-6">
                    {{ $tasks->links() }}
                </div>
            @endif
        @endif
    </div>
</x-layouts.dashboard>
