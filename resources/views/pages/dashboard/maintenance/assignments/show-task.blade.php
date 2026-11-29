<x-layouts.dashboard title="Detail Tugas">
    @php
        $report = $assignment->report;
    @endphp

    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Detail Tugas</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Tiket {{ $report?->ticket_number ?? '—' }}
                </p>
            </div>
            <x-ui.button href="{{ route('maintenance.assignments.my-tasks.index') }}" variant="outline" class="w-full gap-2 sm:w-auto">
                <x-lucide-arrow-left class="h-4 w-4" />
                Kembali ke Tugas Saya
            </x-ui.button>
        </div>

        <x-assignments::assignment-flash-messages />

        <x-ui.card class="space-y-6 p-5 sm:p-6">
            <div class="flex flex-col gap-3 border-b border-border pb-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Laporan</p>
                    <h2 class="mt-1 text-base font-semibold text-foreground">{{ $report?->title ?? 'Laporan tidak tersedia' }}</h2>
                    <p class="mt-1 text-xs text-primary">{{ $report?->ticket_number ?? '—' }}</p>
                </div>
                <x-assignments::assignment-status-badge :status="$assignment->status" />
            </div>

            <div>
                <p class="text-xs font-medium text-muted-foreground">Deskripsi kerusakan</p>
                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-foreground">
                    {{ $report?->description ?: 'Tidak ada deskripsi kerusakan.' }}
                </p>
            </div>

            <div class="grid gap-5 border-t border-border pt-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Fasilitas</p>
                    <p class="mt-1 text-sm font-semibold text-foreground">{{ $report?->facility?->name ?? '—' }}</p>
                    @if ($report?->facility?->code)
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $report->facility->code }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Gedung</p>
                    <p class="mt-1 text-sm font-semibold text-foreground">
                        {{ $report?->building?->name ?? $report?->facility?->building?->name ?? '—' }}
                    </p>
                    @if ($report?->building?->code)
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $report->building->code }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Prioritas</p>
                    <p class="mt-1 text-sm font-semibold text-foreground">{{ $report?->priority?->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Tenggat respons SLA</p>
                    <p class="mt-1 text-sm text-foreground">{{ $assignment->sla_response_due_at?->format('d M Y, H:i') ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Tenggat penyelesaian SLA</p>
                    <p class="mt-1 text-sm text-foreground">{{ $assignment->sla_resolution_due_at?->format('d M Y, H:i') ?? '—' }}</p>
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <p class="text-xs font-medium text-muted-foreground">Catatan instruksi supervisor</p>
                <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-foreground">
                    {{ $assignment->instruction_notes ?: 'Tidak ada catatan instruksi.' }}
                </p>
            </div>

            @if ($assignment->rejection_or_cancel_reason)
                <div class="rounded-lg border border-border bg-secondary/40 p-4">
                    <p class="text-xs font-medium text-muted-foreground">
                        {{ match ($assignment->status) {
                            \App\Enums\AssignmentStatus::RejectedByOfficer => 'Alasan penolakan',
                            \App\Enums\AssignmentStatus::Reassigned => 'Alasan pengalihan',
                            \App\Enums\AssignmentStatus::Cancelled => 'Alasan pembatalan',
                            default => 'Catatan alasan',
                        } }}
                    </p>
                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-foreground">{{ $assignment->rejection_or_cancel_reason }}</p>
                </div>
            @endif
        </x-ui.card>

        @if ($assignment->status === \App\Enums\AssignmentStatus::Assigned)
            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                <form method="POST" action="{{ route('maintenance.assignments.my-tasks.respond', $assignment) }}">
                    @csrf
                    <input type="hidden" name="action" value="accept">
                    <x-ui.button type="submit" class="w-full sm:w-auto">
                        <x-lucide-check class="h-4 w-4" />
                        Terima Tugas
                    </x-ui.button>
                </form>
                <x-danger-button
                    type="button"
                    class="w-full gap-2 sm:w-auto"
                    @click="$dispatch('open-modal', 'reject-task-assignment')"
                >
                    <x-lucide-x class="h-4 w-4" />
                    Tolak Tugas
                </x-danger-button>
            </div>

            <x-assignments::reject-task-modal :assignment="$assignment" />
        @elseif ($assignment->status === \App\Enums\AssignmentStatus::Accepted)
            <form
                method="POST"
                action="{{ route('maintenance.assignments.my-tasks.progress', $assignment) }}"
                class="flex justify-end"
            >
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Enums\AssignmentStatus::InProgress->value }}">
                <x-ui.button type="submit" class="w-full gap-2 sm:w-auto">
                    <x-lucide-wrench class="h-4 w-4" />
                    Mulai Kerjakan
                </x-ui.button>
            </form>
        @elseif ($assignment->status === \App\Enums\AssignmentStatus::InProgress)
            @if ($assignment->repair === null)
                <div class="flex flex-col gap-3 rounded-xl border border-border bg-secondary/50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs leading-relaxed text-foreground">
                        Isi data pelaksanaan perbaikan terlebih dahulu sebelum menyelesaikan tugas.
                    </p>
                    @if (\Illuminate\Support\Facades\Route::has('repair.repairs.create'))
                        <x-ui.button href="{{ route('repair.repairs.create', ['assignment_id' => $assignment->id]) }}" variant="outline" class="w-full shrink-0 sm:w-auto">
                            <x-lucide-file-plus-2 class="h-4 w-4" />
                            Isi Data Perbaikan
                        </x-ui.button>
                    @endif
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('maintenance.assignments.my-tasks.progress', $assignment) }}"
                class="flex justify-end"
            >
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Enums\AssignmentStatus::Completed->value }}">
                <x-ui.button type="submit" class="w-full gap-2 sm:w-auto" :disabled="$assignment->repair === null">
                    <x-lucide-check-check class="h-4 w-4" />
                    Selesaikan Tugas
                </x-ui.button>
            </form>
        @endif
    </div>
</x-layouts.dashboard>
