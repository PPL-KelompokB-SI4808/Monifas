<x-layouts.dashboard title="Ubah Zona Sub-Kawasan">
    <div class="mx-auto max-w-3xl space-y-6">

        {{-- Page Header --}}
        <div class="flex items-center gap-3">
            <a
                href="{{ route('location-and-category.area-zones.index') }}"
                class="inline-flex items-center gap-1.5 rounded-[6px] border border-border bg-background px-3 py-1.5 text-xs font-medium text-muted-foreground transition-all hover:bg-secondary hover:text-foreground hover:-translate-y-px"
            >
                <x-lucide-arrow-left class="h-3.5 w-3.5" />
                <span>Kembali</span>
            </a>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground">Ubah Zona: {{ $areaZone->name }}</h1>
                <p class="mt-0.5 text-xs text-muted-foreground">Perbarui data zona sub-kawasan, jam operasional, atau PIC penanggung jawab.</p>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="rounded-xl border border-border bg-background p-6">
            <form dusk="az-form" action="{{ route('location-and-category.area-zones.update', $areaZone) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                @if($errors->any())
                    <div class="space-y-1 rounded-[8px] border border-error/20 bg-error/10 px-4 py-3 text-sm font-medium text-error">
                        @foreach($errors->all() as $error)
                            <p class="flex items-center gap-2">
                                <x-lucide-alert-circle class="h-4 w-4 shrink-0" />
                                <span>{{ $error }}</span>
                            </p>
                        @endforeach
                    </div>
                @endif

                <div class="border-b border-border pb-3">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
                        <x-lucide-pencil class="h-4 w-4 text-primary" />
                        <span>Informasi Zona &amp; Cakupan Operasional</span>
                    </h3>
                </div>

                <x-location-and-category-area-zones::area-zone-form
                    :areaZone="$areaZone"
                    :locations="$locations"
                />

                <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
                    <a
                        href="{{ route('location-and-category.area-zones.index') }}"
                        class="inline-flex h-[38px] items-center gap-1.5 rounded-[6px] border border-border bg-background px-4 text-sm font-medium text-muted-foreground transition-all hover:bg-secondary hover:text-foreground"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        dusk="az-submit"
                        class="inline-flex h-[38px] cursor-pointer items-center gap-1.5 rounded-[6px] bg-primary px-4 text-sm font-medium text-primary-foreground transition-all hover:bg-primary-hover hover:-translate-y-px active:translate-y-0"
                    >
                        <x-lucide-save class="h-4 w-4" />
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-layouts.dashboard>
