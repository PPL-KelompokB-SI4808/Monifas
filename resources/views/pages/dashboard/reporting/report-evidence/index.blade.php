<x-layouts.dashboard title="Galeri &amp; Arsip Bukti Laporan">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Bukti Media Laporan (Report Evidence)</h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Daftar dan pratinjau terautentikasi bukti foto, video, dan rekaman suara dari laporan kerusakan yang dapat Anda akses.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('reporting.reports.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-3.5 py-2 text-xs font-semibold text-foreground shadow-2xs hover:bg-secondary transition-colors"
                >
                    <x-lucide-file-text class="h-4 w-4 text-primary" />
                    <span>Lihat Daftar Laporan</span>
                </a>
            </div>
        </div>

        <!-- Flash Messages -->
        @if (session('success') || session('status'))
            <div class="flex items-center gap-2 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-xs font-medium text-emerald-600 dark:text-emerald-400 shadow-2xs">
                <x-lucide-check-circle-2 class="h-4 w-4 shrink-0" />
                <span>{{ session('success') ?? session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-2 rounded-xl border border-red-500/20 bg-red-500/10 px-4 py-3 text-xs font-medium text-red-600 dark:text-red-400 shadow-2xs">
                <x-lucide-alert-circle class="h-4 w-4 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Filter Bar -->
        <div class="rounded-xl border border-border bg-background p-4 shadow-2xs">
            <form action="{{ route('reporting.report-evidence.index') }}" method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                <div class="relative sm:col-span-2">
                    <x-lucide-search class="absolute left-3 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nomor tiket, nama file, atau keterangan..."
                        class="w-full rounded-lg border border-border bg-background pl-9 pr-3 py-2 text-xs text-foreground placeholder:text-muted-foreground shadow-2xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    />
                </div>

                <div>
                    <select
                        name="media_type"
                        class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground shadow-2xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                    >
                        <option value="">Semua Tipe Media</option>
                        @foreach ($mediaTypes as $type)
                            <option value="{{ $type->value }}" @selected(request('media_type') === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-secondary px-3 py-2 text-xs font-medium text-foreground hover:bg-secondary/80 transition-colors cursor-pointer"
                    >
                        <x-lucide-filter class="h-3.5 w-3.5" />
                        <span>Terapkan</span>
                    </button>

                    @if (request()->hasAny(['search', 'media_type']))
                        <a
                            href="{{ route('reporting.report-evidence.index') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-border bg-background p-2 text-xs font-medium text-muted-foreground hover:bg-secondary hover:text-foreground transition-colors"
                            title="Reset Filter"
                        >
                            <x-lucide-rotate-ccw class="h-3.5 w-3.5" />
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Pratinjau Galeri Bukti Media -->
        <x-reporting-report-evidence::evidence-gallery-preview
            :evidences="$evidences"
            :showReportInfo="true"
        />

        <!-- Pagination -->
        @if ($evidences->hasPages())
            <div class="rounded-xl border border-border bg-background px-4 py-3 shadow-2xs">
                {{ $evidences->links() }}
            </div>
        @endif
    </div>
</x-layouts.dashboard>
