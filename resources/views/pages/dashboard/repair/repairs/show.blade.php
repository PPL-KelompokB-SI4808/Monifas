<x-layouts.dashboard title="Detail Perbaikan">
    <div class="mx-auto max-w-4xl space-y-5">
        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="flex items-center gap-2 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-xs font-medium text-emerald-600 shadow-2xs dark:text-emerald-400">
                <x-lucide-circle-check class="size-4 shrink-0" />
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-2 rounded-xl border border-red-500/20 bg-red-500/10 px-4 py-3 text-xs font-medium text-red-600 shadow-2xs dark:text-red-400">
                <x-lucide-circle-x class="size-4 shrink-0" />
                {{ session('error') }}
            </div>
        @endif

        {{-- Page Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Detail Perbaikan #{{ $repair->id }}</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">Informasi lengkap pelaksanaan perbaikan fasilitas.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('repair.repairs.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground">
                    <x-lucide-arrow-left class="size-3.5" />
                    Kembali
                </a>

                <a href="{{ route('repair.materials.index', $repair) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-2 text-xs font-medium text-foreground transition-colors hover:bg-secondary">
                    <x-lucide-package class="size-3.5" />
                    Material
                </a>

                @can('delete', $repair)
                    <form method="POST"
                          action="{{ route('repair.repairs.destroy', $repair) }}"
                          onsubmit="return confirm('Yakin ingin menghapus data perbaikan ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs font-medium text-red-600 transition-colors hover:bg-red-500/20 dark:text-red-400">
                            <x-lucide-trash-2 class="size-3.5" />
                            Hapus
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        {{-- Repair Details --}}
        @php
            $statusVal = $repair->status?->value ?? $repair->status ?? '-';
            $conditionLabels = [
                'good' => 'Baik',
                'damaged' => 'Rusak',
                'needs_follow_up' => 'Perlu Tindak Lanjut',
            ];
            $conditionLabel = $conditionLabels[$repair->resulting_facility_condition] ?? ($repair->resulting_facility_condition ?? '-');
        @endphp

        <div class="rounded-xl border border-border bg-background p-6 shadow-2xs">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">Fasilitas</p>
                    <p class="mt-1 text-xs font-medium text-foreground">{{ $repair->facility->name ?? '-' }}</p>
                </div>

                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">Petugas</p>
                    <p class="mt-1 text-xs font-medium text-foreground">{{ $repair->officer->name ?? '-' }}</p>
                </div>

                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">ID Penugasan</p>
                    <p class="mt-1 text-xs text-foreground">#{{ $repair->assignment_id }}</p>
                </div>

                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">ID Laporan</p>
                    <p class="mt-1 text-xs text-foreground">{{ $repair->report_id ? '#' . $repair->report_id : '-' }}</p>
                </div>

                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">Waktu Mulai</p>
                    <p class="mt-1 text-xs text-foreground">{{ $repair->started_at?->format('d-m-Y H:i') ?? '-' }}</p>
                </div>

                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">Waktu Selesai</p>
                    <p class="mt-1 text-xs text-foreground">{{ $repair->ended_at?->format('d-m-Y H:i') ?? '-' }}</p>
                </div>

                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">Status</p>
                    <div class="mt-1">
                        <span class="inline-flex items-center rounded-md border border-border bg-secondary/50 px-2 py-0.5 text-[11px] font-medium text-muted-foreground">
                            {{ $statusVal }}
                        </span>
                    </div>
                </div>

                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">Kondisi Fasilitas Setelah Perbaikan</p>
                    <p class="mt-1 text-xs text-foreground">{{ $conditionLabel }}</p>
                </div>
            </div>

            <div class="mt-5 space-y-4 border-t border-border pt-5">
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">Tindakan Teknis</p>
                    <p class="mt-1 whitespace-pre-line text-xs text-foreground">{{ $repair->technical_action ?: '-' }}</p>
                </div>

                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">Hasil Perbaikan</p>
                    <p class="mt-1 whitespace-pre-line text-xs text-foreground">{{ $repair->repair_result ?: '-' }}</p>
                </div>
            </div>
        </div>

        {{-- Materials Summary --}}
        <div class="overflow-hidden rounded-xl border border-border bg-background shadow-2xs">
            <div class="flex items-center justify-between border-b border-border px-4 py-3">
                <h2 class="text-xs font-semibold text-foreground">Material yang Digunakan</h2>
                <a href="{{ route('repair.materials.index', $repair) }}"
                   class="text-xs font-medium text-primary transition-colors hover:text-primary/80">
                    Kelola Material
                </a>
            </div>

            <table class="min-w-full divide-y divide-border">
                <thead class="bg-secondary/50">
                    <tr>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Material</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Jumlah</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Harga Satuan</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($repair->materials as $material)
                        <tr>
                            <td class="px-4 py-2.5 text-xs font-medium text-foreground">{{ $material->material_name ?? $material->name ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-xs text-foreground">{{ $material->quantity ?? 0 }} {{ $material->unit ?? '' }}</td>
                            <td class="px-4 py-2.5 text-xs text-foreground">Rp {{ number_format((float) ($material->unit_price ?? 0), 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-xs font-medium text-foreground">Rp {{ number_format((float) ($material->subtotal ?? (($material->quantity ?? 0) * ($material->unit_price ?? 0))), 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-xs text-muted-foreground">
                                Belum ada material yang dicatat untuk perbaikan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.dashboard>
