<?php

namespace App\Http\Requests\Reporting\ReportEvidence;

use App\Enums\Permission;
use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;

class StoreReportDiscussionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->is_active) {
            return false;
        }

        $report = $this->route('report');

        if ($report instanceof Report) {
            return $user->can('view', $report) || $user->can('update', $report);
        }

        return $user->hasPermission(Permission::ReportingReportsView)
            || $user->hasPermission(Permission::ReportingReportsCreate);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('is_follow_up_note')) {
            $this->merge([
                'is_follow_up_note' => $this->boolean('is_follow_up_note'),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:2000'],
            'is_follow_up_note' => ['sometimes', 'boolean'],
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
            'message.required' => 'Pesan diskusi wajib diisi.',
            'message.string' => 'Pesan diskusi harus berupa teks.',
            'message.max' => 'Pesan diskusi maksimal 2000 karakter.',
            'is_follow_up_note.boolean' => 'Status catatan tindak lanjut tidak valid.',
        ];
    }
}
