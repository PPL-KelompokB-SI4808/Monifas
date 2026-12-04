<?php

namespace App\Http\Requests\Reporting\ReportEvidence;

use App\Enums\Permission;
use App\Models\ReportDiscussion;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReportDiscussionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Hanya penulis pesan diskusi atau pengguna dengan izin manage-all yang dapat mengubah pesan.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->is_active) {
            return false;
        }

        $discussion = $this->route('report_discussion') ?? $this->route('discussion');

        if (! $discussion instanceof ReportDiscussion) {
            return false;
        }

        return $user->hasPermission(Permission::ReportingReportsManageAll)
            || (int) $discussion->user_id === (int) $user->id;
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
