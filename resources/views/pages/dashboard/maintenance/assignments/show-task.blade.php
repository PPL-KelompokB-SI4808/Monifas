<x-layouts.dashboard title="Detail Tugas">
    @php
        $report = $assignment->report;
        $schedule = $assignment->maintenanceSchedule;
        $isPreventive = $assignment->report_id === null && $assignment->maintenance_schedule_id !== null;
    @endphp

    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Detail Tugas</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    @if ($isPreventive)
                        Preventif · {{ $schedule?->title ?? 'Jadwal tidak tersedia' }}
                    @else
                        Tiket {{ $report?->ticket_number ?? '—' }}
                    @endif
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
                    <p class="text-xs font-medium text-muted-foreground">{{ $isPreventive ? 'Jadwal Preventif' : 'Laporan' }}</p>
                    <h2 class="mt-1 text-base font-semibold text-foreground">
                        {{ $isPreventive ? ($schedule?->title ?? 'Jadwal tidak tersedia') : ($report?->title ?? 'Laporan tidak tersedia') }}
                    </h2>
                    @if ($isPreventive)
                        <div class="mt-2">
                            <x-ui.badge variant="primary">Preventif</x-ui.badge>
                        </div>
                    @else
                        <p class="mt-1 text-xs text-primary">{{ $report?->ticket_number ?? '—' }}</p>
                    @endif
                </div>
                <x-assignments::assignment-status-badge :status="$assignment->status" />
            </div>

            @unless ($isPreventive)
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Deskripsi kerusakan</p>
                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-foreground">
                        {{ $report?->description ?: 'Tidak ada deskripsi kerusakan.' }}
                    </p>
                </div>
            @endunless

            @if ($report !== null)
                <div class="space-y-3 border-t border-border pt-4" dusk="technician-task-evidence-list">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">Bukti laporan</p>
                        @forelse ($report->evidences as $evidence)
                            @php
                                $evidenceUrl = route('reporting.report-evidence.stream', $evidence);
                            @endphp
                            <div
                                class="mt-3 flex flex-col gap-2 rounded-lg border border-border p-3 sm:flex-row sm:items-center sm:justify-between"
                                dusk="technician-task-evidence-{{ $evidence->id }}"
                            >
                                @if ($evidence->media_type === \App\Enums\EvidenceMediaType::Image)
                                    <img
                                        src="{{ $evidenceUrl }}"
                                        alt="{{ $evidence->caption ?? $evidence->original_name }}"
                                        loading="lazy"
                                        class="max-h-48 w-full rounded-md object-cover sm:w-48"
                                        dusk="technician-task-evidence-preview-{{ $evidence->id }}"
                                    />
                                @elseif ($evidence->media_type === \App\Enums\EvidenceMediaType::Video)
                                    <video
                                        controls
                                        preload="metadata"
                                        class="max-h-48 w-full rounded-md bg-black sm:w-48"
                                        dusk="technician-task-evidence-preview-{{ $evidence->id }}"
                                    >
                                        <source src="{{ $evidenceUrl }}" type="{{ $evidence->mime_type }}" />
                                        Browser Anda tidak mendukung pemutar video HTML5.
                                    </video>
                                @elseif ($evidence->media_type === \App\Enums\EvidenceMediaType::Audio)
                                    <audio
                                        controls
                                        preload="metadata"
                                        class="w-full sm:w-48"
                                        dusk="technician-task-evidence-preview-{{ $evidence->id }}"
                                    >
                                        <source src="{{ $evidenceUrl }}" type="{{ $evidence->mime_type }}" />
                                        Browser Anda tidak mendukung pemutar audio HTML5.
                                    </audio>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-foreground">{{ $evidence->original_name }}</p>
                                    @if ($evidence->caption)
                                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $evidence->caption }}</p>
                                    @endif
                                </div>
                                <x-ui.button
                                    href="{{ $evidenceUrl }}"
                                    variant="outline"
                                    size="sm"
                                    class="shrink-0"
                                    dusk="technician-task-evidence-open-{{ $evidence->id }}"
                                >
                                    Lihat bukti
                                </x-ui.button>
                            </div>
                        @empty
                            <p class="mt-2 text-xs text-muted-foreground" dusk="technician-task-no-evidence">
                                Belum ada bukti laporan.
                            </p>
                        @endforelse
                    </div>
                </div>
            @endif

            <div class="grid gap-5 border-t border-border pt-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium text-muted-foreground">Fasilitas</p>
                    <p class="mt-1 text-sm font-semibold text-foreground">
                        {{ $isPreventive ? ($schedule?->facility?->name ?? 'Fasilitas tidak tersedia') : ($report?->facility?->name ?? '—') }}
                    </p>
                    @if ($isPreventive && $schedule?->facility?->code)
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $schedule->facility->code }}</p>
                    @elseif ($report?->facility?->code)
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $report->facility->code }}</p>
                    @endif
                </div>
                @unless ($isPreventive)
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">Gedung</p>
                        <p class="mt-1 text-sm font-semibold text-foreground">
                            {{ $report?->building?->name ?? $report?->facility?->building?->name ?? '—' }}
                        </p>
                        @if ($report?->building?->code)
                            <p class="mt-0.5 text-xs text-muted-foreground">{{ $report->building->code }}</p>
                        @endif
                    </div>
                    <div dusk="technician-task-location">
                        <p class="text-xs font-medium text-muted-foreground">Lokasi</p>
                        <p class="mt-1 text-sm font-semibold text-foreground">{{ $report?->location?->name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">Prioritas</p>
                        <p class="mt-1 text-sm font-semibold text-foreground">{{ $report?->priority?->name ?? '—' }}</p>
                    </div>
                @endunless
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
                <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-foreground" dusk="technician-task-instructions">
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
                    <x-ui.button type="submit" class="w-full sm:w-auto" dusk="technician-task-accept">
                        <x-lucide-check class="h-4 w-4" />
                        Terima Tugas
                    </x-ui.button>
                </form>
                <x-danger-button
                    type="button"
                    class="w-full gap-2 sm:w-auto"
                    @click="$dispatch('open-modal', 'reject-task-assignment')"
                    dusk="technician-task-reject-open"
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
                dusk="technician-task-progress-form"
            >
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Enums\AssignmentStatus::InProgress->value }}">
                <x-ui.button type="submit" class="w-full gap-2 sm:w-auto" dusk="technician-task-start">
                    <x-lucide-wrench class="h-4 w-4" />
                    Mulai Kerjakan
                </x-ui.button>
            </form>
        @elseif ($assignment->status === \App\Enums\AssignmentStatus::InProgress)
            @if ($assignment->report_id !== null && $assignment->repair === null)
                <div class="flex flex-col gap-3 rounded-xl border border-border bg-secondary/50 p-4 sm:flex-row sm:items-center sm:justify-between" dusk="technician-task-repair-required">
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
                dusk="technician-task-progress-form"
            >
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Enums\AssignmentStatus::Completed->value }}">
                <x-ui.button
                    type="submit"
                    class="w-full gap-2 sm:w-auto"
                    :disabled="$assignment->report_id !== null && $assignment->repair === null"
                    dusk="technician-task-complete"
                >
                    <x-lucide-check-check class="h-4 w-4" />
                    Selesaikan Tugas
                </x-ui.button>
            </form>
        @endif
    </div>
</x-layouts.dashboard>
