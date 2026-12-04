<?php

namespace App\Http\Requests\LocationAndCategory\Locations;

use App\Enums\Permission;
use App\Models\AreaZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAreaZoneRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::LocationLocationsManage) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $areaZone = $this->route('area_zone');
        $areaZoneId = $areaZone instanceof AreaZone ? $areaZone->id : $areaZone;

        return [
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('area_zones', 'code')->ignore($areaZoneId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'block_coordinates' => ['nullable', 'string', 'max:255'],
            'operating_hours_start' => ['required', 'date_format:H:i'],
            'operating_hours_end' => ['required', 'date_format:H:i', 'after:operating_hours_start'],
            'pic_name' => ['required', 'string', 'max:150'],
            'pic_contact_phone' => ['required', 'string', 'max:30'],
            'coverage_notes' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operating_hours_start.date_format' => 'Jam mulai operasional harus menggunakan format HH:MM (contoh: 08:00).',
            'operating_hours_end.date_format' => 'Jam selesai operasional harus menggunakan format HH:MM (contoh: 17:00).',
            'operating_hours_end.after' => 'Jam selesai operasional harus setelah jam mulai operasional.',
        ];
    }
}
