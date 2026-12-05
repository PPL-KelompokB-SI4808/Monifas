<?php

namespace App\Http\Requests\Reporting\ReportEvidence;

use App\Enums\Permission;
use App\Models\ReportEvidence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateReportEvidenceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Hanya pengunggah asli atau pengguna dengan izin manage-all yang dapat mengubah bukti.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->is_active) {
            return false;
        }

        $evidence = $this->route('report_evidence') ?? $this->route('evidence');

        if (! $evidence instanceof ReportEvidence) {
            return false;
        }

        return $user->hasPermission(Permission::ReportingReportsManageAll)
            || (int) $evidence->uploaded_by === (int) $user->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => array_merge(['sometimes'], StoreReportEvidenceRequest::fileValidationRules(required: false)),
            'caption' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Configure the validator instance with per-media-type size limits.
     */
    public function withValidator(Validator $validator): void
    {
        StoreReportEvidenceRequest::validatePerMediaSize($validator, $this->file('file'));
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.file' => 'Input bukti harus berupa file yang valid.',
            'file.mimes' => 'Format file tidak didukung. Gunakan foto (jpg, png, webp), video (mp4, webm), atau audio (mp3, wav, ogg, m4a).',
            'file.mimetypes' => 'Tipe MIME file tidak diizinkan demi keamanan.',
            'file.max' => 'Ukuran file melebihi batas maksimal 25 MB.',
            'caption.max' => 'Keterangan bukti maksimal 255 karakter.',
        ];
    }
}
