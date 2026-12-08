@props(['rooms'])

<div class="overflow-hidden rounded-xl border border-border bg-background">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border text-left text-xs">
            <thead>
                <tr class="bg-secondary/40">
                    <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Kode</th>
                    <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Nama Ruangan</th>
                    <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Gedung</th>
                    <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Lantai</th>
                    <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Fungsi</th>
                    <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Kapasitas</th>
                    <th class="px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Status</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border bg-background">
                @forelse($rooms as $room)
                    <tr class="transition-colors hover:bg-secondary/30">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-primary">
                            {{ $room->code }}
                        </td>
                        <td class="px-4 py-3 font-medium text-foreground">
                            {{ $room->name }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ $room->building->name ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-foreground">
                            Lantai {{ $room->floor }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ $room->function_type }}
                        </td>
                        <td class="px-4 py-3 text-foreground">
                            {{ $room->capacity ? $room->capacity.' org' : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($room->is_active)
                                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-0.5 text-[11px] font-medium text-emerald-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full border border-border bg-secondary px-2.5 py-0.5 text-[11px] font-medium text-muted-foreground">
                                    <span class="h-1.5 w-1.5 rounded-full bg-muted-foreground/50"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1">
                                <a href="{{ route('facility.rooms.show', $room) }}"
                                   title="Lihat detail"
                                   class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-border bg-background text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground">
                                    <x-lucide-eye class="h-3.5 w-3.5" />
                                </a>
                                @can('update', $room)
                                    <a href="{{ route('facility.rooms.edit', $room) }}"
                                       title="Ubah"
                                       class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-border bg-background text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground">
                                        <x-lucide-pencil class="h-3.5 w-3.5" />
                                    </a>
                                @endcan
                                @can('delete', $room)
                                    <form action="{{ route('facility.rooms.destroy', $room) }}"
                                          method="POST"
                                          class="inline-block"
                                          onsubmit="return confirm('Yakin ingin menghapus ruangan ini? Ruangan dengan fasilitas terkait akan dinonaktifkan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="Hapus"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-red-500/20 bg-red-500/10 text-red-600 transition-colors hover:bg-red-500/20 cursor-pointer">
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-16 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-secondary text-muted-foreground">
                                    <x-lucide-door-open class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-foreground">Belum ada data ruangan</p>
                                    <p class="mt-0.5 text-xs text-muted-foreground">Tambahkan ruangan baru untuk melengkapi inventaris fasilitas.</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($rooms->hasPages())
        <div class="border-t border-border px-4 py-3">
            {{ $rooms->links() }}
        </div>
    @endif
</div>
