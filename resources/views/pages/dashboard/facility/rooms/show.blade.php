<x-layouts.dashboard title="Detail Ruangan">
    <div class="mx-auto max-w-2xl space-y-5">

        {{-- Page Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('facility.rooms.index') }}"
                   class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-border bg-background text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground">
                    <x-lucide-arrow-left class="h-4 w-4" />
                </a>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Facility › Ruangan</p>
                    <h1 class="mt-0.5 text-xl font-bold tracking-tight text-foreground" style="letter-spacing: -0.02em;">
                        {{ $room->name }}
                    </h1>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @can('update', $room)
                    <a href="{{ route('facility.rooms.edit', $room) }}"
                       class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                        <x-lucide-pencil class="h-3.5 w-3.5" />
                        Ubah
                    </a>
                @endcan
                @can('delete', $room)
                    <form action="{{ route('facility.rooms.destroy', $room) }}"
                          method="POST"
                          class="inline-block"
                          onsubmit="return confirm('Yakin ingin menghapus ruangan ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-red-500/20 bg-red-500/10 px-3.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-500/20 cursor-pointer">
                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                            Hapus
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        {{-- Detail Card --}}
        <div class="rounded-xl border border-border bg-background p-6">
            <div class="flex items-center gap-2 border-b border-border pb-4">
                <x-lucide-door-open class="h-4 w-4 text-primary" />
                <h2 class="text-sm font-semibold text-foreground">Spesifikasi Ruangan</h2>
            </div>

            <dl class="mt-5 grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-muted-foreground">Kode Ruangan</dt>
                    <dd class="mt-1 font-mono text-sm font-semibold text-primary">{{ $room->code }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-muted-foreground">Nama Ruangan</dt>
                    <dd class="mt-1 text-sm font-semibold text-foreground">{{ $room->name }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-muted-foreground">Gedung</dt>
                    <dd class="mt-1 text-sm text-foreground">{{ $room->building->name ?? '—' }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-muted-foreground">Kawasan</dt>
                    <dd class="mt-1 text-sm text-foreground">{{ $room->building?->location?->name ?? '—' }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-muted-foreground">Nomor Lantai</dt>
                    <dd class="mt-1 text-sm font-semibold text-foreground">Lantai {{ $room->floor }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-muted-foreground">Jenis Fungsi</dt>
                    <dd class="mt-1 text-sm text-foreground">{{ $room->function_type }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-muted-foreground">Kapasitas</dt>
                    <dd class="mt-1 text-sm font-semibold text-foreground">
                        {{ $room->capacity ? $room->capacity.' orang' : '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-muted-foreground">Status Operasional</dt>
                    <dd class="mt-1">
                        @if ($room->is_active)
                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-medium text-emerald-600">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full border border-border bg-secondary px-2.5 py-0.5 text-xs font-medium text-muted-foreground">
                                <span class="h-1.5 w-1.5 rounded-full bg-muted-foreground/50"></span>
                                Nonaktif
                            </span>
                        @endif
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-muted-foreground">Deskripsi</dt>
                    <dd class="mt-1 text-sm leading-relaxed text-foreground whitespace-pre-line">
                        {{ $room->description ?: '—' }}
                    </dd>
                </div>
            </dl>
        </div>

        {{-- Fasilitas di Ruangan ini --}}
        @if ($room->facilities->isNotEmpty())
            <div class="rounded-xl border border-border bg-background">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <div class="flex items-center gap-2">
                        <x-lucide-package class="h-4 w-4 text-primary" />
                        <h2 class="text-sm font-semibold text-foreground">Fasilitas di Ruangan Ini</h2>
                    </div>
                    <span class="rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-medium text-primary">
                        {{ $room->facilities->count() }} item
                    </span>
                </div>
                <ul class="divide-y divide-border">
                    @foreach ($room->facilities as $facility)
                        <li class="flex items-center justify-between px-5 py-3 text-xs hover:bg-secondary/30 transition-colors">
                            <div>
                                <span class="font-mono font-semibold text-primary">{{ $facility->code }}</span>
                                <span class="ml-2 text-foreground">{{ $facility->name }}</span>
                            </div>
                            <span class="{{ $facility->is_active ? 'text-emerald-600' : 'text-muted-foreground' }}">
                                {{ $facility->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

    </div>
</x-layouts.dashboard>
