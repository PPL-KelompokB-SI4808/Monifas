
@props([
    'repair',
    'repairCost' => null,
])

@php
    $isEdit = $repairCost !== null;
    $action = $isEdit
        ? route('repair.costs.update', $repairCost)
        : route('repair.costs.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @else
        <input type="hidden" name="repair_id" value="{{ $repair->id }}">
    @endif

    <div class="rounded-xl border border-border bg-background p-4 space-y-4">
        <div>
            <h2 class="text-sm font-semibold text-foreground">
                Rincian Biaya Perbaikan
            </h2>
            <p class="mt-1 text-xs text-muted-foreground">
                Masukkan rincian jasa, vendor, dan biaya operasional.
            </p>
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-medium text-foreground">
                Biaya Material
            </label>
            <input
                type="text"
                value="{{ number_format((float) ($isEdit ? $repairCost->material_cost : $repair->materials()->sum('subtotal')), 0, ',', '.') }}"
                readonly
                class="w-full rounded-lg border border-border bg-secondary/40 px-3 py-2 text-sm text-muted-foreground"
            >
            <p class="mt-1 text-[11px] text-muted-foreground">
                Biaya material dihitung otomatis dari penggunaan material.
            </p>
        </div>

        <div>
            <label for="vendor_service_cost" class="mb-1.5 block text-xs font-medium text-foreground">
                Biaya Jasa & Vendor (Rp)
            </label>
            <input
                id="vendor_service_cost"
                type="number"
                name="vendor_service_cost"
                min="0"
                step="0.01"
                value="{{ old('vendor_service_cost', $repairCost->vendor_service_cost ?? 0) }}"
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground"
            >
            @error('vendor_service_cost')
                <p class="mt-1 text-xs text-destructive">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="operational_cost" class="mb-1.5 block text-xs font-medium text-foreground">
                Biaya Operasional (Rp)
            </label>
            <input
                id="operational_cost"
                type="number"
                name="operational_cost"
                min="0"
                step="0.01"
                value="{{ old('operational_cost', $repairCost->operational_cost ?? 0) }}"
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground"
            >
            @error('operational_cost')
                <p class="mt-1 text-xs text-destructive">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="vendor_name" class="mb-1.5 block text-xs font-medium text-foreground">
                Nama Vendor
            </label>
            <input
                id="vendor_name"
                type="text"
                name="vendor_name"
                maxlength="150"
                value="{{ old('vendor_name', $repairCost->vendor_name ?? '') }}"
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground"
            >
            @error('vendor_name')
                <p class="mt-1 text-xs text-destructive">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="invoice_reference" class="mb-1.5 block text-xs font-medium text-foreground">
                Referensi Invoice
            </label>
            <input
                id="invoice_reference"
                type="text"
                name="invoice_reference"
                maxlength="100"
                value="{{ old('invoice_reference', $repairCost->invoice_reference ?? '') }}"
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground"
            >
            @error('invoice_reference')
                <p class="mt-1 text-xs text-destructive">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="notes" class="mb-1.5 block text-xs font-medium text-foreground">
                Catatan
            </label>
            <textarea
                id="notes"
                name="notes"
                rows="4"
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground"
            >{{ old('notes', $repairCost->notes ?? '') }}</textarea>
            @error('notes')
                <p class="mt-1 text-xs text-destructive">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <a
            href="{{ route('repair.costs.index') }}"
            class="rounded-lg border border-border px-4 py-2 text-center text-xs font-medium text-foreground hover:bg-secondary"
        >
            Batal
        </a>

        <button
            type="submit"
            class="rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-primary-foreground hover:opacity-90"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Biaya' }}
        </button>
    </div>
</form>
