@props([
    'schedule',
    'officers',
])

<x-ui.card class="space-y-5 p-5 sm:p-6">
    <div class="border-b border-border pb-3">
        <h2 class="text-sm font-semibold text-foreground">Tugaskan ke Petugas</h2>
        <p class="mt-1 text-xs text-muted-foreground">Pilih petugas aktif untuk menjalankan pemeliharaan berikutnya.</p>
    </div>

    @if (! $schedule->is_active)
        <div class="rounded-lg border border-border bg-secondary px-4 py-3 text-xs text-muted-foreground">
            Jadwal nonaktif tidak dapat ditugaskan.
        </div>
    @else
        <form method="POST" action="{{ route('maintenance.schedules.assign', $schedule) }}" class="space-y-4">
            @csrf

            <div>
                <label for="officer_id" class="block text-xs font-medium text-foreground">
                    Petugas <span class="text-primary">*</span>
                </label>
                <select
                    name="officer_id"
                    id="officer_id"
                    required
                    @disabled($officers->isEmpty())
                    @class([
                        'mt-1.5 w-full rounded-lg border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring disabled:cursor-not-allowed disabled:opacity-50',
                        'border-border' => ! $errors->has('officer_id'),
                        'border-primary' => $errors->has('officer_id'),
                    ])
                >
                    <option value="">Pilih petugas</option>
                    @foreach ($officers as $officer)
                        <option value="{{ $officer->id }}" @selected((string) old('officer_id') === (string) $officer->id)>
                            {{ $officer->user?->name ?? 'Pengguna #' . $officer->user_id }} · {{ $officer->employee_code }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('officer_id')" class="mt-1.5" />
                @if ($officers->isEmpty())
                    <p class="mt-1.5 text-[11px] text-muted-foreground">Belum ada petugas aktif yang dapat menerima penugasan.</p>
                @endif
            </div>

            <div>
                <label for="instruction_notes" class="block text-xs font-medium text-foreground">Catatan instruksi</label>
                <textarea
                    name="instruction_notes"
                    id="instruction_notes"
                    rows="3"
                    maxlength="1000"
                    placeholder="Tambahkan instruksi khusus (opsional)"
                    @class([
                        'mt-1.5 w-full rounded-lg border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring',
                        'border-border' => ! $errors->has('instruction_notes'),
                        'border-primary' => $errors->has('instruction_notes'),
                    ])
                >{{ old('instruction_notes') }}</textarea>
                <x-input-error :messages="$errors->get('instruction_notes')" class="mt-1.5" />
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit" class="w-full gap-2 sm:w-auto" :disabled="$officers->isEmpty()">
                    <x-lucide-user-check class="h-4 w-4" />
                    Tugaskan
                </x-ui.button>
            </div>
        </form>
    @endif
</x-ui.card>
