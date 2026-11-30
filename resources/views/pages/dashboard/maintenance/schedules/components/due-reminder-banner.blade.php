@props([
    'upcomingCount',
    'overdueCount',
])

@if ($upcomingCount > 0 || $overdueCount > 0)
    <div class="grid gap-3 sm:grid-cols-2">
        @if ($overdueCount > 0)
            <div class="flex items-center gap-3 rounded-xl border border-error/20 bg-error/5 px-4 py-3 text-error">
                <x-lucide-triangle-alert class="h-5 w-5 shrink-0" />
                <div>
                    <p class="text-sm font-semibold">{{ $overdueCount }} jadwal terlambat</p>
                    <p class="mt-0.5 text-xs">Periksa jadwal yang telah melewati tanggal jatuh tempo.</p>
                </div>
            </div>
        @endif

        @if ($upcomingCount > 0)
            <div class="flex items-center gap-3 rounded-xl border border-warning/20 bg-warning/5 px-4 py-3 text-warning">
                <x-lucide-calendar-clock class="h-5 w-5 shrink-0" />
                <div>
                    <p class="text-sm font-semibold">{{ $upcomingCount }} jadwal jatuh tempo dalam 7 hari</p>
                    <p class="mt-0.5 text-xs">Pastikan petugas dan persiapan pemeliharaan tersedia.</p>
                </div>
            </div>
        @endif
    </div>
@endif
