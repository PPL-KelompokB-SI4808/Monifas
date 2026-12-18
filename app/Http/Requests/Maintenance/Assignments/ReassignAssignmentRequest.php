<?php

namespace App\Http\Requests\Maintenance\Assignments;

use Illuminate\Contracts\Validation\ValidationRule;

class ReassignAssignmentRequest extends AbstractAssignmentRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->officerRules(), [
            'reason' => ['required', 'string', 'max:1000'],
        ]);
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->officerMessages('Petugas baru wajib dipilih.'), [
            'reason.required' => 'Alasan pengalihan penugasan wajib diisi.',
            'reason.string' => 'Alasan pengalihan penugasan harus berupa teks.',
            'reason.max' => 'Alasan pengalihan penugasan maksimal 1000 karakter.',
        ]);
    }
}
