<?php

namespace App\Http\Requests\Maintenance\Assignments;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondAssignmentRequest extends FormRequest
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
            'action' => ['required', Rule::in(['accept', 'reject'])],
            'reason' => ['nullable', 'required_if:action,reject', 'string', 'max:1000'],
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
            'action.required' => 'Tindakan respons penugasan wajib dipilih.',
            'action.in' => 'Tindakan respons hanya dapat berupa terima atau tolak.',
            'reason.required_if' => 'Alasan penolakan penugasan wajib diisi.',
            'reason.string' => 'Alasan penolakan penugasan harus berupa teks.',
            'reason.max' => 'Alasan penolakan penugasan maksimal 1000 karakter.',
        ];
    }
}
