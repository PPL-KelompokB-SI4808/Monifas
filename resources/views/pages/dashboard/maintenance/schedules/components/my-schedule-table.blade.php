@props(['schedules'])

<div class="overflow-hidden rounded-xl border border-border bg-background shadow-2xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-border bg-secondary/40 font-medium text-muted-foreground">
                <tr>
                    <th scope="col" class="py-3 pl-4 pr-3 sm:pl-6">Jadwal</th>
                    <th scope="col" class="px-3 py-3">Fasilitas</th>
                    <th scope="col" class="px-3 py-3">Interval</th>
                    <th scope="col" class="px-3 py-3">Jatuh tempo berikutnya</th>
                    <th scope="col" class="px-3 py-3">Status jadwal</th>
                    <th scope="col" class="py-3 pl-3 pr-4 sm:pr-6">Status penugasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($schedules as $schedule)
                    <tr class="hover:bg-muted/30">
                        <td class="min-w-52 py-3.5 pl-4 pr-3 font-semibold text-foreground sm:pl-6">
                            {{ $schedule->title }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5 text-foreground">
                            {{ $schedule->facility?->name ?? 'Fasilitas tidak tersedia' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5 text-foreground">
                            {{ $schedule->interval_type->label() }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5 text-foreground">
                            {{ $schedule->next_due_date->format('d M Y') }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5">
                            <x-ui.badge :variant="$schedule->is_active ? 'success' : 'default'">
                                {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-ui.badge>
                        </td>
                        <td class="px-3 py-3.5">
                            <div class="flex flex-wrap gap-2">
                                @foreach ($schedule->assignments as $assignment)
                                    <x-assignments::assignment-status-badge :status="$assignment->status" />
                                @endforeach
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center">
                            <div class="mx-auto flex max-w-xs flex-col items-center text-center">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-muted/60 text-muted-foreground">
                                    <x-lucide-calendar-days class="h-6 w-6" />
                                </span>
                                <h2 class="mt-3 text-sm font-semibold text-foreground">Belum ada jadwal preventif</h2>
                                <p class="mt-1 text-xs text-muted-foreground">Jadwal yang ditugaskan kepada Anda akan muncul di sini.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($schedules->hasPages())
        <div class="border-t border-border px-4 py-3 sm:px-6">
            {{ $schedules->links() }}
        </div>
    @endif
</div>
