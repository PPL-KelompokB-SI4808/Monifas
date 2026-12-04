@props([
    'report',
])

<div
    x-data="reportingReportEvidence({
        uploadUrl: '{{ route('reporting.report-evidence.store', $report) }}',
        csrfToken: '{{ csrf_token() }}'
    })"
    class="rounded-xl border border-border bg-background p-6 shadow-2xs space-y-4"
>
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xs font-bold text-muted-foreground uppercase tracking-wider flex items-center gap-2">
                <x-lucide-upload-cloud class="h-4 w-4 text-primary" />
                <span>Unggah Bukti Media Kerusakan</span>
            </h2>
            <p class="text-[11px] text-muted-foreground mt-0.5">
                Foto (JPG, PNG, WEBP maks. 5 MB), Video (MP4, WEBM maks. 25 MB), atau Rekaman Suara (MP3, WAV, OGG, M4A maks. 10 MB).
            </p>
        </div>
    </div>

    <!-- Dropzone Area -->
    <div
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="handleDrop($event)"
        :class="isDragging ? 'border-primary bg-primary/5' : 'border-border bg-secondary/20 hover:bg-secondary/35'"
        class="rounded-xl border-2 border-dashed p-5 text-center transition-colors space-y-3"
    >
        <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-primary/10 text-primary">
            <x-lucide-file-plus-2 class="h-5 w-5" />
        </div>

        <div class="space-y-1">
            <p class="text-xs font-semibold text-foreground">
                Seret &amp; lepas file di sini, atau pilih langsung dari perangkat Anda
            </p>
            <p class="text-[11px] text-muted-foreground">
                Mendukung unggahan banyak file sekaligus dengan penyimpanan privat terenkripsi.
            </p>
        </div>

        <!-- Input Buttons (Multi-file & Mobile Camera Capture NF-RPT-07) -->
        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
            <label class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-primary-foreground shadow-2xs hover:bg-primary/90 transition-colors cursor-pointer">
                <x-lucide-folder-open class="h-3.5 w-3.5" />
                <span>Pilih Berkas</span>
                <input
                    type="file"
                    multiple
                    accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,.mp3,.wav,.ogg,.m4a,image/jpeg,image/png,image/webp,video/mp4,video/webm,audio/mpeg,audio/wav,audio/ogg,audio/mp4"
                    @change="handleFileInput($event)"
                    class="sr-only"
                />
            </label>

            <label class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-2 text-xs font-medium text-foreground hover:bg-secondary transition-colors cursor-pointer">
                <x-lucide-camera class="h-3.5 w-3.5 text-primary" />
                <span>Kamera Foto</span>
                <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    capture="environment"
                    @change="handleFileInput($event)"
                    class="sr-only"
                />
            </label>

            <label class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-2 text-xs font-medium text-foreground hover:bg-secondary transition-colors cursor-pointer">
                <x-lucide-video class="h-3.5 w-3.5 text-primary" />
                <span>Rekam Video</span>
                <input
                    type="file"
                    accept="video/mp4,video/webm"
                    capture="environment"
                    @change="handleFileInput($event)"
                    class="sr-only"
                />
            </label>
        </div>
    </div>

    <!-- Keterangan Opsional -->
    <div x-show="queue.length > 0" style="display: none;" class="space-y-3">
        <div>
            <label for="evidence_caption" class="text-[11px] font-semibold text-foreground block mb-1">
                Keterangan Bukti (Opsional)
            </label>
            <input
                id="evidence_caption"
                type="text"
                x-model="caption"
                maxlength="255"
                placeholder="Misal: Foto kondisi pipa bocor dari sudut koridor barat..."
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground shadow-2xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            />
        </div>

        <!-- Antrean & Indikator Progres Unggahan -->
        <div class="space-y-2">
            <template x-for="item in queue" :key="item.id">
                <div class="rounded-lg border border-border bg-secondary/20 p-3 space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-foreground truncate" x-text="item.name"></p>
                            <p class="text-[11px] text-muted-foreground">
                                <span x-text="item.sizeLabel"></span>
                                &bull;
                                <span class="uppercase" x-text="item.mediaType"></span>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span
                                x-show="item.status === 'pending'"
                                class="rounded-full bg-secondary px-2 py-0.5 text-[10px] font-medium text-muted-foreground"
                            >Menunggu</span>
                            <span
                                x-show="item.status === 'uploading'"
                                class="rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary"
                                x-text="item.progress + '%'"
                            ></span>
                            <span
                                x-show="item.status === 'done'"
                                class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400"
                            >Selesai</span>
                            <span
                                x-show="item.status === 'error'"
                                class="rounded-full bg-red-500/10 px-2 py-0.5 text-[10px] font-semibold text-red-600 dark:text-red-400"
                            >Gagal</span>

                            <button
                                type="button"
                                x-show="!isUploading && item.status !== 'uploading'"
                                @click="removeItem(item.id)"
                                class="rounded p-1 text-muted-foreground hover:bg-secondary hover:text-foreground cursor-pointer"
                                title="Hapus dari antrean"
                            >
                                <x-lucide-x class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div
                        x-show="item.status === 'uploading' || item.status === 'done'"
                        class="h-1.5 w-full overflow-hidden rounded-full bg-secondary"
                    >
                        <div
                            :class="item.status === 'done' ? 'bg-emerald-500' : 'bg-primary'"
                            class="h-full transition-all duration-150"
                            :style="`width: ${item.progress}%`"
                        ></div>
                    </div>

                    <p
                        x-show="item.error"
                        x-text="item.error"
                        class="text-[11px] text-red-600 dark:text-red-400"
                    ></p>
                </div>
            </template>
        </div>

        <!-- Tombol Aksi Unggah -->
        <div class="flex items-center justify-end gap-2 pt-1">
            <button
                type="button"
                x-show="hasCompleted && !isUploading"
                @click="window.location.reload()"
                class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-2 text-xs font-medium text-foreground hover:bg-secondary transition-colors cursor-pointer"
            >
                <x-lucide-refresh-cw class="h-3.5 w-3.5" />
                <span>Muat Ulang Galeri</span>
            </button>

            <button
                type="button"
                x-show="pendingCount > 0"
                :disabled="isUploading"
                @click="uploadAll()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-primary-foreground shadow-2xs hover:bg-primary/90 disabled:opacity-50 transition-colors cursor-pointer"
            >
                <x-lucide-upload class="h-3.5 w-3.5" />
                <span x-text="isUploading ? 'Mengunggah...' : `Unggah (${pendingCount} File)`"></span>
            </button>
        </div>
    </div>
</div>
