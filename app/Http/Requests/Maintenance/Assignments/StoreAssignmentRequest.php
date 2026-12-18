<?php

namespace App\Http\Requests\Maintenance\Assignments;

use Illuminate\Contracts\Validation\ValidationRule;

class StoreAssignmentRequest extends AbstractAssignmentRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge([
            'report_id' => ['required', 'exists:reports,id'],
            'instruction_notes' => ['nullable', 'string', 'max:1000'],
        ], $this->officerRules());
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->officerMessages(), [
            'report_id.required' => 'Laporan wajib dipilih.',
            'report_id.exists' => 'Laporan yang dipilih tidak valid.',
            'instruction_notes.string' => 'Instruksi penugasan harus berupa teks.',
            'instruction_notes.max' => 'Instruksi penugasan maksimal 1000 karakter.',
        ]);
    }
}
