
@props([
    'grandTotal' => 0,
    'componentRecap' => [],
    'totalRepairs' => 0,
])

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">

    {{-- Total Biaya --}}
    <x-ui.card class="p-4">
        <div class="flex items-center justify-between">
            <p class="text-xs font-medium text-muted-foreground">
                Total Biaya Perbaikan
            </p>
            <x-lucide-wallet class="h-5 w-5 text-muted-foreground" />
        </div>

        <p class="mt-3 text-xl font-bold text-foreground">
            Rp {{ number_format((float) $grandTotal, 0, ',', '.') }}
        </p>
    </x-ui.card>

    {{-- Jumlah Perbaikan --}}
    <x-ui.card class="p-4">
        <div class="flex items-center justify-between">
            <p class="text-xs font-medium text-muted-foreground">
                Jumlah Perbaikan
            </p>
            <x-lucide-wrench class="h-5 w-5 text-muted-foreground" />
        </div>

        <p class="mt-3 text-xl font-bold text-foreground">
            {{ number_format($totalRepairs, 0, ',', '.') }}
        </p>
    </x-ui.card>

    {{-- Biaya Material --}}
    <x-ui.card class="p-4">
        <div class="flex items-center justify-between">
            <p class="text-xs font-medium text-muted-foreground">
                Biaya Material
            </p>
            <x-lucide-package class="h-5 w-5 text-muted-foreground" />
        </div>

        <p class="mt-3 text-xl font-bold text-foreground">
            Rp {{ number_format((float) ($componentRecap['material'] ?? 0), 0, ',', '.') }}
        </p>
    </x-ui.card>

    {{-- Jasa dan Vendor --}}
    <x-ui.card class="p-4">
        <div class="flex items-center justify-between">
            <p class="text-xs font-medium text-muted-foreground">
                Jasa & Vendor
            </p>
            <x-lucide-handshake class="h-5 w-5 text-muted-foreground" />
        </div>

        <p class="mt-3 text-xl font-bold text-foreground">
            Rp {{ number_format((float) ($componentRecap['vendor_service'] ?? 0), 0, ',', '.') }}
        </p>
    </x-ui.card>

    {{-- Biaya Operasional --}}
    <x-ui.card class="p-4">
        <div class="flex items-center justify-between">
            <p class="text-xs font-medium text-muted-foreground">
                Biaya Operasional
            </p>
            <x-lucide-settings class="h-5 w-5 text-muted-foreground" />
        </div>

        <p class="mt-3 text-xl font-bold text-foreground">
            Rp {{ number_format((float) ($componentRecap['operational'] ?? 0), 0, ',', '.') }}
        </p>
    </x-ui.card>

</div>
