@props([
    'report',
    'discussions',
])

<div class="rounded-xl border border-border bg-background p-6 shadow-2xs space-y-5">
    <div class="flex items-center justify-between border-b border-border pb-3">
        <div>
            <h2 class="text-xs font-bold text-muted-foreground uppercase tracking-wider flex items-center gap-2">
                <x-lucide-messages-square class="h-4 w-4 text-primary" />
                <span>Utas Diskusi &amp; Catatan Tindak Lanjut ({{ $discussions->count() }})</span>
            </h2>
            <p class="text-[11px] text-muted-foreground mt-0.5">
                Komunikasi interaktif antara pelapor, supervisor, dan teknisi terkait tiket #{{ $report->ticket_number }}.
            </p>
        </div>
    </div>

    <!-- Daftar Pesan Diskusi -->
    <div class="space-y-3">
        @forelse ($discussions as $discussion)
            @php
                $isMine = (int) auth()->id() === (int) $discussion->user_id;
                $canManage = auth()->user()?->hasPermission(\App\Enums\Permission::ReportingReportsManageAll) || $isMine;
            @endphp
            <div
                x-data="{ editing: false }"
                class="rounded-xl border p-4 space-y-2 {{ $discussion->is_follow_up_note ? 'border-amber-500/30 bg-amber-500/5' : 'border-border bg-secondary/15' }}"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary">
                            {{ substr($discussion->user?->name ?? 'U', 0, 1) }}
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-bold text-foreground">{{ $discussion->user?->name ?? 'Pengguna' }}</span>
                                @if ($discussion->user?->role)
                                    <span class="rounded-md bg-secondary px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">
                                        {{ $discussion->user->role->name }}
                                    </span>
                                @endif
                                @if ($discussion->is_follow_up_note)
                                    <span class="inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-500/10 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300">
                                        <x-lucide-bookmark-check class="h-3 w-3" />
                                        <span>Catatan Tindak Lanjut</span>
                                    </span>
                                @endif
                            </div>
                            <span class="text-[10px] text-muted-foreground block">
                                {{ $discussion->created_at?->translatedFormat('d M Y, H:i') }}
                            </span>
                        </div>
                    </div>

                    @if ($canManage)
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                @click="editing = !editing"
                                class="rounded-lg border border-border bg-background px-2 py-1 text-[11px] font-medium text-muted-foreground hover:bg-secondary hover:text-foreground transition-colors cursor-pointer"
                            >
                                Ubah
                            </button>

                            <form
                                action="{{ route('reporting.report-discussions.destroy', $discussion) }}"
                                method="POST"
                                onsubmit="return confirm('Hapus pesan diskusi ini?');"
                                class="inline-block"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="rounded-lg border border-red-500/20 bg-red-500/10 px-2 py-1 text-[11px] font-medium text-red-600 dark:text-red-400 hover:bg-red-500/20 transition-colors cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endif
                </div>

                <!-- Mode Tampil -->
                <div x-show="!editing" class="text-xs text-foreground leading-relaxed whitespace-pre-line pl-9">
                    {{ $discussion->message }}
                </div>

                <!-- Mode Edit Inline -->
                @if ($canManage)
                    <form
                        x-show="editing"
                        style="display: none;"
                        action="{{ route('reporting.report-discussions.update', $discussion) }}"
                        method="POST"
                        class="pl-9 space-y-2"
                    >
                        @csrf
                        @method('PUT')
                        <textarea
                            name="message"
                            rows="2"
                            required
                            maxlength="2000"
                            class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        >{{ $discussion->message }}</textarea>

                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2 text-[11px] text-foreground cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="is_follow_up_note"
                                    value="1"
                                    @checked($discussion->is_follow_up_note)
                                    class="rounded border-border text-primary focus:ring-primary"
                                />
                                <span>Tandai sebagai Catatan Tindak Lanjut</span>
                            </label>

                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="editing = false"
                                    class="rounded-lg border border-border bg-background px-2.5 py-1 text-[11px] font-medium text-muted-foreground hover:bg-secondary cursor-pointer"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="rounded-lg bg-primary px-3 py-1 text-[11px] font-semibold text-primary-foreground hover:bg-primary/90 cursor-pointer"
                                >
                                    Simpan
                                </button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-border bg-secondary/20 py-8 text-center space-y-1.5">
                <p class="text-xs font-semibold text-foreground">Belum Ada Diskusi</p>
                <p class="text-[11px] text-muted-foreground">
                    Mulai percakapan atau tambahkan catatan tindak lanjut untuk laporan ini.
                </p>
            </div>
        @endforelse
    </div>

    <!-- Form Tambah Diskusi -->
    <form
        action="{{ route('reporting.report-discussions.store', $report) }}"
        method="POST"
        class="pt-4 border-t border-border space-y-3"
    >
        @csrf
        <div class="space-y-1.5">
            <label for="discussion_message" class="text-xs font-semibold text-foreground block">
                Tambahkan Komentar / Tindak Lanjut
            </label>
            <textarea
                id="discussion_message"
                name="message"
                rows="3"
                required
                maxlength="2000"
                placeholder="Tulis tanggapan, klarifikasi lokasi, atau catatan tindak lanjut perbaikan..."
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground shadow-2xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            >{{ old('message') }}</textarea>
            @error('message')
                <p class="text-[11px] text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <label class="inline-flex items-center gap-2 text-xs text-foreground cursor-pointer">
                <input
                    type="checkbox"
                    name="is_follow_up_note"
                    value="1"
                    @checked(old('is_follow_up_note'))
                    class="rounded border-border text-primary focus:ring-primary"
                />
                <span>Tandai sebagai Catatan Tindak Lanjut</span>
            </label>

            <button
                type="submit"
                class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-primary-foreground shadow-2xs hover:bg-primary/90 transition-colors cursor-pointer"
            >
                <x-lucide-send class="h-3.5 w-3.5" />
                <span>Kirim Pesan</span>
            </button>
        </div>
    </form>
</div>
