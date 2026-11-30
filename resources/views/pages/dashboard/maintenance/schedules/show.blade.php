<x-layouts.dashboard title="Detail Jadwal Pemeliharaan">
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Detail Jadwal Pemeliharaan</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">{{ $schedule->title }}</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <x-ui.button href="{{ route('maintenance.schedules.index') }}" variant="outline" class="w-full gap-2 sm:w-auto">
                    <x-lucide-arrow-left class="h-4 w-4" />
                    Kembali
                </x-ui.button>
                <x-ui.button href="{{ route('maintenance.schedules.edit', $schedule) }}" variant="outline" class="w-full gap-2 sm:w-auto">
                    <x-lucide-pencil class="h-4 w-4" />
                    Edit
                </x-ui.button>
            </div>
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

        <x-ui.card class="space-y-6 p-5 sm:p-6">
            <div class="flex flex-col gap-3 border-b border-border pb-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Nama jadwal</p>
                    <h2 class="mt-1 text-base font-semibold text-foreground">{{ $schedule->title }}</h2>
                    @if ($schedule->description)
                        <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-muted-foreground">{{ $schedule->description }}</p>
                    @endif
                </div>
                <x-ui.badge :variant="$schedule->is_active ? 'success' : 'default'">
                    {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                </x-ui.badge>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Fasilitas</p>
                    <p class="mt-1 text-sm font-semibold text-foreground">{{ $schedule->facility?->name ?? 'Fasilitas tidak tersedia' }}</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ $schedule->facility?->code ?? '—' }}
                        @if ($schedule->facility?->building)
                            · {{ $schedule->facility->building->name }}
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Interval</p>
                    <p class="mt-1 text-sm text-foreground">{{ $schedule->interval_type->label() }} ({{ $schedule->interval_days }} hari)</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Tanggal mulai</p>
                    <p class="mt-1 text-sm text-foreground">{{ $schedule->start_date->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Tanggal berakhir</p>
                    <p class="mt-1 text-sm text-foreground">{{ $schedule->end_date?->format('d M Y') ?? 'Tidak ditentukan' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Jatuh tempo berikutnya</p>
                    <p class="mt-1 text-sm font-semibold text-foreground">{{ $schedule->next_due_date->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Terakhir diselesaikan</p>
                    <p class="mt-1 text-sm text-foreground">{{ $schedule->last_completed_at?->format('d M Y, H:i') ?? 'Belum pernah diselesaikan' }}</p>
                </div>
            </div>
        </x-ui.card>

        <x-maintenance-schedules::schedule-assign-form :schedule="$schedule" :officers="$officers" />

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-border px-4 py-3 sm:px-6">
                <h2 class="text-sm font-semibold text-foreground">Riwayat Penugasan</h2>
                <p class="mt-1 text-xs text-muted-foreground">Daftar penugasan yang pernah dibuat dari jadwal ini.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-secondary/40 font-medium text-muted-foreground">
                        <tr>
                            <th scope="col" class="py-3 pl-4 pr-3 sm:pl-6">Petugas</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                            <th scope="col" class="px-3 py-3">Tenggat penyelesaian</th>
                            <th scope="col" class="px-3 py-3">Catatan instruksi</th>
                            <th scope="col" class="py-3 pl-3 pr-4 text-right sm:pr-6">Tanggal ditugaskan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($assignments as $assignment)
                            <tr class="hover:bg-muted/30">
                                <td class="whitespace-nowrap py-3.5 pl-4 pr-3 sm:pl-6">
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-medium text-foreground">{{ $assignment->officer?->user?->name ?? 'Petugas tidak tersedia' }}</span>
                                        <span class="text-[11px] text-muted-foreground">{{ $assignment->officer?->employee_code ?? '—' }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    <x-assignments::assignment-status-badge :status="$assignment->status" />
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-foreground">{{ $assignment->sla_resolution_due_at->format('d M Y, H:i') }}</td>
                                <td class="max-w-xs px-3 py-3.5 text-muted-foreground">
                                    <span class="line-clamp-2">{{ $assignment->instruction_notes ?: '—' }}</span>
                                </td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-4 text-right text-foreground sm:pr-6">{{ $assignment->created_at->format('d M Y, H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-12 text-center">
                                    <div class="mx-auto flex max-w-xs flex-col items-center text-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-muted/60 text-muted-foreground">
                                            <x-lucide-clipboard-list class="h-6 w-6" />
                                        </span>
                                        <h3 class="mt-3 text-sm font-semibold text-foreground">Belum ada riwayat penugasan</h3>
                                        <p class="mt-1 text-xs text-muted-foreground">Penugasan dari jadwal ini akan muncul di sini.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-layouts.dashboard>
