@props(['categories'])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-border bg-background overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-border bg-muted/40 text-muted-foreground font-medium">
                <tr>
                    <th scope="col" class="py-3 px-4">Kode</th>
                    <th scope="col" class="py-3 px-4">Nama Kategori</th>
                    <th scope="col" class="py-3 px-4">Deskripsi</th>
                    <th scope="col" class="py-3 px-4 text-center">Fasilitas Terkait</th>
                    <th scope="col" class="py-3 px-4 text-center">Status</th>
                    <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border text-foreground">
                @forelse($categories as $category)
                    <tr dusk="fc-row-{{ $category->id }}" class="hover:bg-muted/30 transition-colors">
                        <td class="py-3.5 px-4 font-mono font-semibold text-primary">
                            {{ $category->code }}
                        </td>
                        <td class="py-3.5 px-4">
                            <a
                                href="{{ route('location-and-category.facility-categories.show', $category) }}"
                                class="font-medium hover:underline text-foreground"
                            >
                                {{ $category->name }}
                            </a>
                        </td>
                        <td class="py-3.5 px-4 text-muted-foreground max-w-xs truncate" title="{{ $category->description }}">
                            {{ $category->description ?: '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium bg-muted text-muted-foreground">
                                <x-lucide-box class="h-3 w-3" />
                                <span>{{ $category->facilities_count ?? 0 }} unit</span>
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($category->is_active)
                                <span class="inline-flex items-center gap-1 rounded-full border border-success/20 bg-success/10 px-2.5 py-0.5 text-[11px] font-medium text-success">
                                    <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                    <span>Aktif</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full border border-border bg-secondary px-2.5 py-0.5 text-[11px] font-medium text-muted-foreground">
                                    <span class="h-1.5 w-1.5 rounded-full bg-muted-foreground"></span>
                                    <span>Nonaktif</span>
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center justify-end gap-1">
                                <!-- Toggle Status Form -->
                                @can('toggleStatus', $category)
                                    <form
                                        action="{{ route('location-and-category.facility-categories.toggle-status', $category) }}"
                                        method="POST"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            dusk="fc-toggle-{{ $category->id }}"
                                            title="{{ $category->is_active ? 'Nonaktifkan Kategori' : 'Aktifkan Kategori' }}"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-border text-muted-foreground hover:bg-secondary hover:text-foreground transition-colors"
                                        >
                                            @if($category->is_active)
                                                <x-lucide-toggle-right class="h-4 w-4 text-emerald-500" />
                                            @else
                                                <x-lucide-toggle-left class="h-4 w-4 text-muted-foreground" />
                                            @endif
                                        </button>
                                    </form>
                                @endcan

                                <!-- Detail -->
                                <a
                                    href="{{ route('location-and-category.facility-categories.show', $category) }}"
                                    dusk="fc-show-{{ $category->id }}"
                                    title="Lihat Detail"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-border text-muted-foreground hover:bg-secondary hover:text-foreground transition-colors"
                                >
                                    <x-lucide-eye class="h-3.5 w-3.5" />
                                </a>

                                <!-- Edit -->
                                @can('update', $category)
                                    <a
                                        href="{{ route('location-and-category.facility-categories.edit', $category) }}"
                                        dusk="fc-edit-{{ $category->id }}"
                                        title="Edit Kategori"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-border text-muted-foreground hover:bg-secondary hover:text-foreground transition-colors"
                                    >
                                        <x-lucide-pencil class="h-3.5 w-3.5" />
                                    </a>
                                @endcan

                                <!-- Delete (FR-LCT-06 Soft Delete) -->
                                @can('delete', $category)
                                    <form
                                        action="{{ route('location-and-category.facility-categories.destroy', $category) }}"
                                        method="POST"
                                        class="inline"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini? Kategori yang memiliki fasilitas terhubung akan dinonaktifkan secara aman via Soft Delete.');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            dusk="fc-delete-{{ $category->id }}"
                                            title="Hapus Kategori"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-500/20 text-red-500 hover:bg-red-500/10 transition-colors"
                                        >
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-muted-foreground">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <x-lucide-boxes class="h-8 w-8 text-muted-foreground/50" />
                                <p class="text-xs font-medium">Belum ada data kategori fasilitas ditemukan.</p>
                                @can(\App\Enums\Permission::LocationFacilityCategoriesManage->value)
                                    <a
                                        href="{{ route('location-and-category.facility-categories.create') }}"
                                        class="inline-flex items-center gap-1.5 text-xs text-primary hover:underline font-medium"
                                    >
                                        <x-lucide-plus class="h-3.5 w-3.5" />
                                        <span>Tambah Kategori Baru</span>
                                    </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($categories->hasPages())
        <div class="border-t border-border p-3">
            {{ $categories->links() }}
        </div>
    @endif
</div>
