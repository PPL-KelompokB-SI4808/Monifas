@props(['facilities'])

@php
    $headClass = 'px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground';
    $iconClass = 'inline-flex h-7 w-7 items-center justify-center rounded-md border border-border text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground';
@endphp

<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border text-left text-xs">
            <thead>
                <tr class="bg-secondary/40">
                    <th class="{{ $headClass }}">Kode</th>
                    <th class="{{ $headClass }}">Nama Fasilitas</th>
                    <th class="{{ $headClass }}">Kategori</th>
                    <th class="{{ $headClass }}">Penempatan</th>
                    <th class="{{ $headClass }}">Kondisi</th>
                    <th class="{{ $headClass }}">Status</th>
                    <th class="{{ $headClass }} text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($facilities as $facility)
                    <tr dusk="facility-row-{{ $facility->id }}" class="transition-colors hover:bg-secondary/30">
                        <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold text-primary">{{ $facility->code }}</td>
                        <td class="px-4 py-3 font-medium text-foreground">{{ $facility->name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ $facility->category?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            <span class="block text-foreground">{{ $facility->building?->name ?? '—' }}</span>
                            <span class="block text-[11px]">{{ $facility->room?->name ?? 'Tanpa ruangan' }} · {{ $facility->location?->name ?? '—' }}</span>
                        </td>
                        <td class="px-4 py-3"><x-facility-facilities::condition-badge :condition="$facility->condition" /></td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$facility->is_active ? 'success' : 'default'">
                                {{ $facility->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-ui.badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1">
                                <a href="{{ route('facility.facilities.show', $facility) }}" dusk="facility-show-{{ $facility->id }}" title="Lihat detail" class="{{ $iconClass }}">
                                    <x-lucide-eye class="h-3.5 w-3.5" />
                                </a>
                                @can('update', $facility)
                                    <a href="{{ route('facility.facilities.edit', $facility) }}" dusk="facility-edit-{{ $facility->id }}" title="Ubah" class="{{ $iconClass }}">
                                        <x-lucide-pencil class="h-3.5 w-3.5" />
                                    </a>
                                @endcan
                                @can('delete', $facility)
                                    <form action="{{ route('facility.facilities.destroy', $facility) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus fasilitas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" dusk="facility-delete-{{ $facility->id }}" title="Hapus" class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-error/20 bg-error/10 text-error hover:bg-error/20">
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-16 text-center">
                            <p class="text-sm font-medium text-foreground">Belum ada data fasilitas</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">Tambahkan fasilitas baru atau ubah filter pencarian.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($facilities->hasPages())
        <div class="border-t border-border px-4 py-3">{{ $facilities->links() }}</div>
    @endif
</x-ui.card>
