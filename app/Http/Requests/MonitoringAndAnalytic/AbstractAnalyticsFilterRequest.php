<?php

namespace App\Http\Requests\MonitoringAndAnalytic;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class AbstractAnalyticsFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to access analytics filter endpoints.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasAnyRole(
            UserRole::Admin,
            UserRole::Management,
            UserRole::Supervisor,
        );
    }

    /**
     * Shared date range validation rules.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function dateRangeRules(bool $conditionalAfter = true): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => $conditionalAfter
                ? ['nullable', 'date', Rule::when($this->filled('start_date'), ['after_or_equal:start_date'])]
                : ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * Shared location, building, facility, and officer filter rules.
     *
     * @return array<string, array<int, string>>
     */
    protected function locationAndOfficerRules(): array
    {
        return [
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'officer_id' => ['nullable', 'integer', 'exists:maintenance_officers,id'],
        ];
    }

    /**
     * Shared Indonesian validation messages for analytics filters.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.date' => 'Tanggal mulai tidak valid.',
            'end_date.date' => 'Tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
            'location_id.integer' => 'Lokasi harus berupa ID yang valid.',
            'location_id.exists' => 'Lokasi yang dipilih tidak valid.',
            'building_id.integer' => 'Gedung harus berupa ID yang valid.',
            'building_id.exists' => 'Gedung yang dipilih tidak valid.',
            'facility_id.integer' => 'Fasilitas harus berupa ID yang valid.',
            'facility_id.exists' => 'Fasilitas yang dipilih tidak valid.',
            'officer_id.integer' => 'Petugas harus berupa ID yang valid.',
            'officer_id.exists' => 'Petugas yang dipilih tidak valid.',
        ];
    }
}
