@props([
    'schedule' => null,
    'facilities',
    'intervals',
    'action',
    'method' => 'POST',
])

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if (in_array(strtoupper($method), ['PUT', 'PATCH']))
        @method($method)
    @endif

    <x-ui.card class="space-y-5 p-5 sm:p-6">
        <div class="border-b border-border pb-3">
            <h2 class="text-sm font-semibold text-foreground">
                {{ $schedule ? 'Informasi Jadwal' : 'Informasi Jadwal Baru' }}
            </h2>
            <p class="mt-1 text-xs text-muted-foreground">Isi detail fasilitas dan frekuensi pemeliharaan.</p>
        </div>

        <div>
            <label for="facility_id" class="block text-xs font-medium text-foreground">
                Fasilitas <span class="text-primary">*</span>
            </label>
            <select
                name="facility_id"
                id="facility_id"
                required
                @class([
                    'mt-1.5 w-full rounded-lg border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring',
                    'border-border' => ! $errors->has('facility_id'),
                    'border-primary' => $errors->has('facility_id'),
                ])
            >
                <option value="">Pilih fasilitas</option>
                @foreach ($facilities as $facility)
                    <option
                        value="{{ $facility->id }}"
                        @selected((string) old('facility_id', $schedule?->facility_id) === (string) $facility->id)
                    >
                        {{ $facility->name }} · {{ $facility->code }}
                        @if ($facility->building)
                            ({{ $facility->building->name }})
                        @endif
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('facility_id')" class="mt-1.5" />
            @if ($facilities->isEmpty())
                <p class="mt-1.5 text-[11px] text-muted-foreground">Tidak ada fasilitas aktif yang dapat dijadwalkan.</p>
            @endif
        </div>

        <div>
            <label for="title" class="block text-xs font-medium text-foreground">
                Nama jadwal <span class="text-primary">*</span>
            </label>
            <input
                type="text"
                name="title"
                id="title"
                value="{{ old('title', $schedule?->title) }}"
                maxlength="200"
                required
                @class([
                    'mt-1.5 w-full rounded-lg border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring',
                    'border-border' => ! $errors->has('title'),
                    'border-primary' => $errors->has('title'),
                ])
            />
            <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
        </div>

        <div>
            <label for="description" class="block text-xs font-medium text-foreground">Deskripsi</label>
            <textarea
                name="description"
                id="description"
                rows="4"
                maxlength="2000"
                placeholder="Deskripsi pekerjaan pemeliharaan (opsional)"
                @class([
                    'mt-1.5 w-full rounded-lg border bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring',
                    'border-border' => ! $errors->has('description'),
                    'border-primary' => $errors->has('description'),
                ])
            >{{ old('description', $schedule?->description) }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="interval_type" class="block text-xs font-medium text-foreground">
                    Interval pemeliharaan <span class="text-primary">*</span>
                </label>
                <select
                    name="interval_type"
                    id="interval_type"
                    required
                    @class([
                        'mt-1.5 w-full rounded-lg border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring',
                        'border-border' => ! $errors->has('interval_type'),
                        'border-primary' => $errors->has('interval_type'),
                    ])
                >
                    <option value="">Pilih interval</option>
                    @foreach ($intervals as $interval)
                        <option
                            value="{{ $interval->value }}"
                            @selected(old('interval_type', $schedule?->interval_type?->value) === $interval->value)
                        >
                            {{ $interval->label() }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('interval_type')" class="mt-1.5" />
            </div>

            <div>
                <label for="start_date" class="block text-xs font-medium text-foreground">
                    Tanggal mulai <span class="text-primary">*</span>
                </label>
                <input
                    type="date"
                    name="start_date"
                    id="start_date"
                    value="{{ old('start_date', $schedule?->start_date?->format('Y-m-d') ?? now()->toDateString()) }}"
                    required
                    @class([
                        'mt-1.5 w-full rounded-lg border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring',
                        'border-border' => ! $errors->has('start_date'),
                        'border-primary' => $errors->has('start_date'),
                    ])
                />
                <x-input-error :messages="$errors->get('start_date')" class="mt-1.5" />
            </div>
        </div>

        <div>
            <label for="end_date" class="block text-xs font-medium text-foreground">Tanggal berakhir</label>
            <input
                type="date"
                name="end_date"
                id="end_date"
                value="{{ old('end_date', $schedule?->end_date?->format('Y-m-d')) }}"
                @class([
                    'mt-1.5 w-full rounded-lg border bg-background px-3 py-2 text-xs text-foreground focus:border-primary focus:outline-none focus:ring-1 focus:ring-ring',
                    'border-border' => ! $errors->has('end_date'),
                    'border-primary' => $errors->has('end_date'),
                ])
            />
            <x-input-error :messages="$errors->get('end_date')" class="mt-1.5" />
        </div>

        <div class="flex items-start gap-3 border-t border-border pt-4">
            <input type="hidden" name="is_active" value="0" />
            <input
                type="checkbox"
                name="is_active"
                id="is_active"
                value="1"
                @checked((bool) old('is_active', $schedule?->is_active ?? true))
                class="mt-0.5 h-4 w-4 rounded border-border bg-background text-primary focus:ring-ring focus:ring-offset-0"
            />
            <div>
                <label for="is_active" class="text-xs font-medium text-foreground">Jadwal aktif</label>
                <p class="mt-0.5 text-[11px] text-muted-foreground">Jadwal aktif dapat digunakan untuk membuat penugasan.</p>
                <x-input-error :messages="$errors->get('is_active')" class="mt-1.5" />
            </div>
        </div>
    </x-ui.card>

    @if ($errors->has('error'))
        <div class="rounded-xl border border-border bg-secondary px-4 py-3 text-xs font-medium text-foreground">
            {{ $errors->first('error') }}
        </div>
    @endif

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <x-ui.button href="{{ $schedule ? route('maintenance.schedules.show', $schedule) : route('maintenance.schedules.index') }}" variant="outline" class="w-full sm:w-auto">
            Batal
        </x-ui.button>
        <x-ui.button type="submit" class="w-full sm:w-auto" :disabled="$facilities->isEmpty()">
            {{ $schedule ? 'Simpan Perubahan' : 'Simpan Jadwal' }}
        </x-ui.button>
    </div>
</form>
