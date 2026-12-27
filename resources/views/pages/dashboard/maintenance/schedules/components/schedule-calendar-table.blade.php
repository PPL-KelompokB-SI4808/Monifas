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
                    <th scope="col" class="px-3 py-3">Status</th>
                    <th scope="col" class="py-3 pl-3 pr-4 text-right sm:pr-6">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($schedules as $schedule)
                    @php
                        $isOverdue = $schedule->next_due_date->lt(today());
                        $isUpcoming = ! $isOverdue && $schedule->next_due_date->lte(today()->addDays(7));
                    @endphp
                    <tr dusk="schedule-row-{{ $schedule->id }}" class="hover:bg-muted/30">
                        <td class="min-w-52 py-3.5 pl-4 pr-3 sm:pl-6">
                            <a href="{{ route('maintenance.schedules.show', $schedule) }}" class="font-semibold text-foreground hover:text-primary">
                                {{ $schedule->title }}
                            </a>
                            <p class="mt-0.5 text-[11px] text-muted-foreground">
                                {{ $schedule->description ? \Illuminate\Support\Str::limit($schedule->description, 70) : 'Tanpa deskripsi' }}
                            </p>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5">
                            <div class="flex flex-col gap-0.5">
                                <span class="font-medium text-foreground">{{ $schedule->facility?->name ?? 'Fasilitas tidak tersedia' }}</span>
                                <span class="text-[11px] text-muted-foreground">{{ $schedule->facility?->code ?? '—' }}</span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5 text-foreground">
                            {{ $schedule->interval_type->label() }}
                            <span class="block text-[11px] text-muted-foreground">{{ $schedule->interval_days }} hari</span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5">
                            <p class="font-medium text-foreground">{{ $schedule->next_due_date->format('d M Y') }}</p>
                            <x-ui.badge @class([
                                'mt-1 border-error/20 bg-error/5 text-error' => $isOverdue,
                                'mt-1 border-warning/20 bg-warning/5 text-warning' => ! $isOverdue && $isUpcoming,
                                'mt-1 border-border bg-secondary text-muted-foreground' => ! $isOverdue && ! $isUpcoming,
                            ])>
                                {{ $isOverdue ? 'Terlambat' : ($isUpcoming ? 'Segera' : 'Terjadwal') }}
                            </x-ui.badge>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5">
                            <x-ui.badge :variant="$schedule->is_active ? 'success' : 'default'">
                                {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-ui.badge>
                        </td>
                        <td class="whitespace-nowrap py-3.5 pl-3 pr-4 text-right sm:pr-6">
                            <div class="flex items-center justify-end gap-1">
                                <x-ui.button href="{{ route('maintenance.schedules.show', $schedule) }}" variant="outline" class="gap-1.5 px-3 py-1.5 text-xs">
                                    <x-lucide-eye class="h-3.5 w-3.5" />
                                    Detail
                                </x-ui.button>
                                <x-ui.button href="{{ route('maintenance.schedules.edit', $schedule) }}" variant="outline" class="gap-1.5 px-3 py-1.5 text-xs">
                                    <x-lucide-pencil class="h-3.5 w-3.5" />
                                    Edit
                                </x-ui.button>
                                <form method="POST" action="{{ route('maintenance.schedules.toggle-active', $schedule) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="rounded-md p-1.5 text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                                        title="{{ $schedule->is_active ? 'Nonaktifkan jadwal' : 'Aktifkan jadwal' }}"
                                    >
                                        @if ($schedule->is_active)
                                            <x-lucide-toggle-right class="h-4 w-4" />
                                            <span class="sr-only">Nonaktifkan jadwal</span>
                                        @else
                                            <x-lucide-toggle-left class="h-4 w-4" />
                                            <span class="sr-only">Aktifkan jadwal</span>
                                        @endif
                                    </button>
                                </form>
                                <form
                                    method="POST"
                                    action="{{ route('maintenance.schedules.destroy', $schedule) }}"
                                    onsubmit="return confirm('Hapus jadwal pemeliharaan ini?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        dusk="schedule-delete-{{ $schedule->id }}"
                                        class="rounded-md p-1.5 text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                                        title="Hapus jadwal"
                                    >
                                        <x-lucide-trash-2 class="h-4 w-4" />
                                        <span class="sr-only">Hapus jadwal</span>
                                    </button>
                                </form>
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
                                <h2 class="mt-3 text-sm font-semibold text-foreground">Belum ada jadwal pemeliharaan</h2>
                                <p class="mt-1 text-xs text-muted-foreground">Buat jadwal preventif untuk memulai perencanaan pemeliharaan.</p>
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
