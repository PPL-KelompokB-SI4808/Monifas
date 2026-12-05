@props([
    'report' => null,
    'evidences',
    'showReportInfo' => false,
])

<div
    x-data="{
        lightboxOpen: false,
        lightboxUrl: '',
        lightboxTitle: ''
    }"
    @keydown.escape.window="lightboxOpen = false"
    class="rounded-xl border border-border bg-background p-6 shadow-2xs space-y-4"
>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-border pb-3">
        <div>
            <h2 class="text-xs font-bold text-muted-foreground uppercase tracking-wider flex items-center gap-2">
                <x-lucide-images class="h-4 w-4 text-primary" />
                <span>Galeri Bukti Media ({{ $evidences->count() }})</span>
            </h2>
            <p class="text-[11px] text-muted-foreground mt-0.5">
                Akses media terautentikasi &amp; terisolasi hanya untuk pelapor, supervisor, dan teknisi terkait.
            </p>
        </div>

        <!-- Quick Capture Form Mobile (NF-RPT-07) sebagai fallback non-JS / unggah cepat satu ketukan -->
        @if ($report)
            <form
                action="{{ route('reporting.report-evidence.store', $report) }}"
                method="POST"
                enctype="multipart/form-data"
                class="flex items-center gap-2"
            >
                @csrf
                <label class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-2.5 py-1.5 text-[11px] font-medium text-foreground hover:bg-secondary transition-colors cursor-pointer">
                    <x-lucide-camera class="h-3.5 w-3.5 text-primary" />
                    <span>Tangkap Cepat</span>
                    <input
                        type="file"
                        name="file"
                        accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,audio/mpeg,audio/wav,audio/ogg,audio/mp4"
                        capture="environment"
                        onchange="this.form.submit()"
                        class="sr-only"
                    />
                </label>
            </form>
        @endif
    </div>

    @if ($evidences->isEmpty())
        <div class="rounded-xl border border-dashed border-border bg-secondary/20 py-10 text-center space-y-2">
            <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-secondary text-muted-foreground">
                <x-lucide-image-off class="h-5 w-5" />
            </div>
            <p class="text-xs font-semibold text-foreground">Belum Ada Bukti Media</p>
            <p class="text-[11px] text-muted-foreground">
                Unggah foto, video, atau rekaman suara untuk memperjelas kondisi kerusakan fasilitas.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach ($evidences as $evidence)
                @php
                    $streamUrl = route('reporting.report-evidence.stream', $evidence);
                    $downloadUrl = route('reporting.report-evidence.stream', ['report_evidence' => $evidence, 'download' => 1]);
                    $sizeKb = $evidence->file_size / 1024;
                    $sizeFormatted = $sizeKb >= 1024
                        ? number_format($sizeKb / 1024, 1) . ' MB'
                        : number_format($sizeKb, 0) . ' KB';
                    $canDelete = auth()->user()?->hasPermission(\App\Enums\Permission::ReportingReportsManageAll)
                        || (int) auth()->id() === (int) $evidence->uploaded_by;
                @endphp

                <div class="rounded-xl border border-border bg-secondary/15 overflow-hidden flex flex-col">
                    <!-- Media Preview Area -->
                    <div class="bg-secondary/40 flex items-center justify-center min-h-[180px] max-h-[240px] overflow-hidden relative">
                        @if ($evidence->media_type === \App\Enums\EvidenceMediaType::Image)
                            <button
                                type="button"
                                @click="lightboxUrl = '{{ $streamUrl }}'; lightboxTitle = '{{ e($evidence->caption ?? $evidence->original_name) }}'; lightboxOpen = true"
                                class="w-full h-full flex items-center justify-center cursor-zoom-in group"
                            >
                                <img
                                    src="{{ $streamUrl }}"
                                    alt="{{ $evidence->caption ?? $evidence->original_name }}"
                                    loading="lazy"
                                    class="max-h-[240px] w-full object-cover group-hover:scale-[1.02] transition-transform"
                                />
                            </button>
                        @elseif ($evidence->media_type === \App\Enums\EvidenceMediaType::Video)
                            <video
                                controls
                                preload="metadata"
                                class="w-full max-h-[240px] bg-black"
                            >
                                <source src="{{ $streamUrl }}" type="{{ $evidence->mime_type }}" />
                                Browser Anda tidak mendukung pemutar video HTML5.
                            </video>
                        @elseif ($evidence->media_type === \App\Enums\EvidenceMediaType::Audio)
                            <div class="w-full p-4 space-y-3 text-center">
                                <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-primary/10 text-primary">
                                    <x-lucide-mic class="h-5 w-5" />
                                </div>
                                <audio controls preload="metadata" class="w-full">
                                    <source src="{{ $streamUrl }}" type="{{ $evidence->mime_type }}" />
                                    Browser Anda tidak mendukung pemutar audio HTML5.
                                </audio>
                            </div>
                        @endif
                    </div>

                    <!-- Metadata & Action Footer -->
                    <div class="p-3.5 space-y-2 flex-1 flex flex-col justify-between bg-background">
                        <div class="space-y-1">
                            @if ($showReportInfo && $evidence->report)
                                <div class="flex items-center justify-between gap-2 pb-1 border-b border-border/60">
                                    <a
                                        href="{{ route('reporting.reports.show', $evidence->report) }}"
                                        class="font-mono text-[11px] font-bold text-primary hover:underline truncate"
                                    >
                                        {{ $evidence->report->ticket_number }}
                                    </a>
                                    <span class="text-[10px] text-muted-foreground truncate">
                                        Pelapor: {{ $evidence->report->reporter?->name ?? $evidence->report->reporter_name ?? 'Anonim' }}
                                    </span>
                                </div>
                            @endif

                            <div class="flex items-start justify-between gap-2">
                                <span class="text-xs font-semibold text-foreground line-clamp-1" title="{{ $evidence->original_name }}">
                                    {{ $evidence->original_name }}
                                </span>
                                <span class="shrink-0 rounded-md border border-border bg-secondary px-1.5 py-0.5 text-[10px] font-semibold text-muted-foreground">
                                    {{ $evidence->media_type->label() }}
                                </span>
                            </div>

                            @if ($evidence->caption)
                                <p class="text-[11px] text-foreground/90 leading-snug">{{ $evidence->caption }}</p>
                            @endif

                            <p class="text-[10px] text-muted-foreground">
                                {{ $sizeFormatted }} &bull; {{ $evidence->uploader?->name ?? 'Pengguna' }} &bull; {{ $evidence->created_at?->translatedFormat('d M Y, H:i') }}
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-border">
                            <a
                                href="{{ $downloadUrl }}"
                                class="inline-flex items-center gap-1 rounded-lg border border-border bg-background px-2.5 py-1 text-[11px] font-medium text-muted-foreground hover:bg-secondary hover:text-foreground transition-colors"
                                title="Unduh Bukti"
                            >
                                <x-lucide-download class="h-3 w-3" />
                                <span>Unduh</span>
                            </a>

                            @if ($canDelete)
                                <form
                                    action="{{ route('reporting.report-evidence.destroy', $evidence) }}"
                                    method="POST"
                                    onsubmit="return confirm('Hapus bukti media ini secara permanen?');"
                                    class="inline-block"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1 rounded-lg border border-red-500/20 bg-red-500/10 px-2.5 py-1 text-[11px] font-medium text-red-600 dark:text-red-400 hover:bg-red-500/20 transition-colors cursor-pointer"
                                    >
                                        <x-lucide-trash-2 class="h-3 w-3" />
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Lightbox Modal untuk Foto -->
    <div
        x-show="lightboxOpen"
        x-transition.opacity
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4"
        @click.self="lightboxOpen = false"
    >
        <div class="relative max-w-4xl w-full space-y-2">
            <div class="flex items-center justify-between text-white text-xs px-1">
                <span class="font-semibold truncate" x-text="lightboxTitle"></span>
                <button
                    type="button"
                    @click="lightboxOpen = false"
                    class="rounded-lg bg-white/10 p-1.5 hover:bg-white/20 transition-colors cursor-pointer"
                >
                    <x-lucide-x class="h-4 w-4" />
                </button>
            </div>
            <img
                :src="lightboxUrl"
                :alt="lightboxTitle"
                class="max-h-[80vh] w-full object-contain rounded-xl bg-black/40"
            />
        </div>
    </div>
</div>
