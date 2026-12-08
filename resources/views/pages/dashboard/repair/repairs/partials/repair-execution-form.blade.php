@php
    use App\Enums\FacilityCondition;
    use App\Enums\RepairExecutionStatus;

    $isEdit = isset($repair);
    $currentCondition = $isEdit ? $repair->resulting_facility_condition : null;
    $currentStatus = $isEdit ? $repair->status : null;
    $selectedCondition = old(
        'resulting_facility_condition',
        $currentCondition instanceof FacilityCondition
            ? $currentCondition->value
            : ($currentCondition ?? FacilityCondition::Good->value)
    );
    $selectedStatus = old(
        'status',
        $currentStatus instanceof RepairExecutionStatus
            ? $currentStatus->value
            : ($currentStatus ?? RepairExecutionStatus::InProgress->value)
    );
@endphp

<div class="space-y-4">
    <div>
        <label for="assignment_id" class="mb-1 block text-xs font-medium text-foreground">
            Penugasan
        </label>
        <select name="assignment_id" id="assignment_id"
                @disabled($isEdit)
                @required(! $isEdit)
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring disabled:opacity-60">
            <option value="">-- Pilih Penugasan --</option>
            @foreach ($assignments ?? [] as $assignment)
                <option value="{{ $assignment->id }}"
                    @selected((string) old('assignment_id', $repair->assignment_id ?? '') === (string) $assignment->id)>
                    #{{ $assignment->id }} — {{ $assignment->report?->ticket_number ?? 'Preventif' }} ({{ $assignment->officer?->user?->name ?? $assignment->officer?->employee_code ?? '-' }})
                </option>
            @endforeach
        </select>
        @error('assignment_id')
            <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="report_id" class="mb-1 block text-xs font-medium text-foreground">
            Laporan Terkait <span class="text-muted-foreground">(Opsional)</span>
        </label>
        <select name="report_id" id="report_id"
                class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring">
            <option value="">-- Tidak Terkait Laporan / Pemeliharaan Rutin --</option>
            @foreach ($reports ?? [] as $reportOption)
                <option value="{{ $reportOption->id }}"
                    @selected((string) old('report_id', $repair->report_id ?? '') === (string) $reportOption->id)>
                    {{ $reportOption->ticket_number }} — {{ $reportOption->title }}
                </option>
            @endforeach
        </select>
        @error('report_id')
            <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="facility_id" class="mb-1 block text-xs font-medium text-foreground">
                Fasilitas
            </label>
            <select name="facility_id" id="facility_id"
                    @disabled($isEdit)
                    @required(! $isEdit)
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring disabled:opacity-60">
                <option value="">-- Pilih Fasilitas --</option>
                @foreach ($facilities ?? [] as $facilityOption)
                    <option value="{{ $facilityOption->id }}"
                        @selected((string) old('facility_id', $repair->facility_id ?? '') === (string) $facilityOption->id)>
                        {{ $facilityOption->name }} ({{ $facilityOption->code }})
                    </option>
                @endforeach
            </select>
            @error('facility_id')
                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="officer_id" class="mb-1 block text-xs font-medium text-foreground">
                Petugas Pelaksana
            </label>
            <select name="officer_id" id="officer_id"
                    @disabled($isEdit)
                    @required(! $isEdit)
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring disabled:opacity-60">
                <option value="">-- Pilih Petugas --</option>
                @foreach ($officers ?? [] as $officerOption)
                    <option value="{{ $officerOption->id }}"
                        @selected((string) old('officer_id', $repair->officer_id ?? '') === (string) $officerOption->id)>
                        {{ $officerOption->user?->name ?? '-' }} ({{ $officerOption->employee_code }})
                    </option>
                @endforeach
            </select>
            @error('officer_id')
                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="started_at" class="mb-1 block text-xs font-medium text-foreground">
                Waktu Mulai
            </label>
            <input type="datetime-local" name="started_at" id="started_at"
                   value="{{ old('started_at', isset($repair) && $repair->started_at ? $repair->started_at->format('Y-m-d\TH:i') : '') }}"
                   required
                   class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring">
            @error('started_at')
                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="ended_at" class="mb-1 block text-xs font-medium text-foreground">
                Waktu Selesai <span class="text-muted-foreground">(Opsional)</span>
            </label>
            <input type="datetime-local" name="ended_at" id="ended_at"
                   value="{{ old('ended_at', isset($repair) && $repair->ended_at ? $repair->ended_at->format('Y-m-d\TH:i') : '') }}"
                   class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring">
            @error('ended_at')
                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="technical_action" class="mb-1 block text-xs font-medium text-foreground">
            Tindakan Teknis
        </label>
        <textarea name="technical_action" id="technical_action" rows="4" required
                  class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring">{{ old('technical_action', $repair->technical_action ?? '') }}</textarea>
        @error('technical_action')
            <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="repair_result" class="mb-1 block text-xs font-medium text-foreground">
            Hasil Perbaikan
        </label>
        <textarea name="repair_result" id="repair_result" rows="3"
                  class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring">{{ old('repair_result', $repair->repair_result ?? '') }}</textarea>
        @error('repair_result')
            <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="resulting_facility_condition" class="mb-1 block text-xs font-medium text-foreground">
                Kondisi Fasilitas Setelah Perbaikan
            </label>
            <select name="resulting_facility_condition" id="resulting_facility_condition" required
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring">
                @foreach ($conditions ?? FacilityCondition::cases() as $condition)
                    <option value="{{ $condition->value }}"
                        @selected($selectedCondition === $condition->value)>
                        {{ $condition->label() }}
                    </option>
                @endforeach
            </select>
            @error('resulting_facility_condition')
                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="status" class="mb-1 block text-xs font-medium text-foreground">
                Status Pelaksanaan
            </label>
            <select name="status" id="status" required
                    class="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring">
                @foreach ($statuses ?? RepairExecutionStatus::cases() as $statusOption)
                    <option value="{{ $statusOption->value }}"
                        @selected($selectedStatus === $statusOption->value)>
                        {{ $statusOption->label() }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex gap-3 border-t border-border pt-4">
        <button type="submit"
                class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-medium text-primary-foreground shadow-2xs transition-colors hover:bg-primary/90">
            <x-lucide-save class="size-3.5" />
            Simpan
        </button>
        <a href="{{ route('repair.repairs.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground">
            <x-lucide-x class="size-3.5" />
            Batal
        </a>
    </div>
</div>
