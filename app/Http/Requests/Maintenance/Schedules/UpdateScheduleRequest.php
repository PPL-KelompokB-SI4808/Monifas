<?php

namespace App\Http\Requests\Maintenance\Schedules;

use App\Enums\ScheduleInterval;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Supervisor));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'facility_id' => [
                'required',
                Rule::exists('facilities', 'id')->whereNull('deleted_at'),
            ],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'interval_type' => ['required', Rule::enum(ScheduleInterval::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['sometimes', 'boolean'],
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
            'facility_id.required' => 'Fasilitas wajib dipilih.',
            'facility_id.exists' => 'Fasilitas yang dipilih tidak valid.',
            'title.required' => 'Nama jadwal wajib diisi.',
            'title.string' => 'Nama jadwal harus berupa teks.',
            'title.max' => 'Nama jadwal maksimal 200 karakter.',
            'description.string' => 'Deskripsi jadwal harus berupa teks.',
            'description.max' => 'Deskripsi jadwal maksimal 2000 karakter.',
            'interval_type.required' => 'Interval jadwal wajib dipilih.',
            'interval_type.enum' => 'Interval jadwal yang dipilih tidak valid.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date' => 'Tanggal mulai harus berupa tanggal yang valid.',
            'end_date.date' => 'Tanggal selesai harus berupa tanggal yang valid.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'is_active.boolean' => 'Status jadwal harus aktif atau tidak aktif.',
        ];
    }
}
