<?php

namespace App\Http\Requests\MonitoringAndAnalytic\SlaMonitoring;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SlaMonitoringFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && (
            $user->hasRole(UserRole::Admin)
            || $user->hasRole(UserRole::Management)
            || $user->hasRole(UserRole::Supervisor)
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'officer_id' => ['nullable', 'exists:maintenance_officers,id'],
            'priority_id' => ['nullable', 'exists:report_priorities,id'],
        ];
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.date' => 'Tanggal mulai tidak valid.',
            'end_date.date' => 'Tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
            'officer_id.exists' => 'Petugas yang dipilih tidak valid.',
            'priority_id.exists' => 'Prioritas yang dipilih tidak valid.',
        ];
    }
}
