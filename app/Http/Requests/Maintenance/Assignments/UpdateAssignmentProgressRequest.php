<?php

namespace App\Http\Requests\Maintenance\Assignments;

use App\Enums\AssignmentStatus;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssignmentProgressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasRole(UserRole::Technician);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    AssignmentStatus::InProgress->value,
                    AssignmentStatus::Completed->value,
                ]),
            ],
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
            'status.required' => 'Status progres penugasan wajib dipilih.',
            'status.in' => 'Status progres hanya dapat berupa dalam pengerjaan atau selesai.',
        ];
    }
}
