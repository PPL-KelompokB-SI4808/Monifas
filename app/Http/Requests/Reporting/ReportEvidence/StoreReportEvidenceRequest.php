<?php

namespace App\Http\Requests\Reporting\ReportEvidence;

use App\Enums\EvidenceMediaType;
use App\Enums\Permission;
use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class StoreReportEvidenceRequest extends FormRequest
{
    /**
     * Batas ukuran maksimum per tipe media dalam kilobyte (KB).
     */
    public const MAX_IMAGE_KB = 5120;  // 5 MB

    public const MAX_AUDIO_KB = 10240; // 10 MB

    public const MAX_VIDEO_KB = 25600; // 25 MB

    /**
     * Ekstensi yang diizinkan sesuai NF-SEC-04.
     *
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'mp4',
        'webm',
        'mp3',
        'wav',
        'ogg',
        'm4a',
    ];

    /**
     * MIME type strict yang diizinkan sesuai NF-SEC-04.
     *
     * @var list<string>
     */
    public const ALLOWED_MIME_TYPES = [
        // Foto
        'image/jpeg',
        'image/png',
        'image/webp',
        // Video
        'video/mp4',
        'video/webm',
        // Rekaman suara / Audio
        'audio/mpeg',
        'audio/mp3',
        'audio/wav',
        'audio/x-wav',
        'audio/wave',
        'audio/ogg',
        'application/ogg',
        'audio/mp4',
        'audio/x-m4a',
        'audio/m4a',
    ];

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

        return $user->hasPermission(Permission::ReportingReportEvidenceView)
            || $user->hasPermission(Permission::ReportingReportsCreate);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => self::fileValidationRules(required: true),
            'caption' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Shared strict file validation rules for evidence uploads.
     *
     * @return list<string>
     */
    public static function fileValidationRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:'.implode(',', self::ALLOWED_EXTENSIONS),
            'mimetypes:'.implode(',', self::ALLOWED_MIME_TYPES),
            'max:'.self::MAX_VIDEO_KB,
        ];
    }

    /**
     * Configure the validator instance with per-media-type size limits.
     */
    public function withValidator(Validator $validator): void
    {
        self::validatePerMediaSize($validator, $this->file('file'));
    }

    /**
     * Enforce strict size limits based on detected media type (Image / Audio / Video).
     */
    public static function validatePerMediaSize(Validator $validator, mixed $file): void
    {
        $validator->after(function (Validator $validator) use ($file): void {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                return;
            }

            $mimeType = (string) ($file->getMimeType() ?? $file->getClientMimeType());
            $mediaType = EvidenceMediaType::fromMimeType($mimeType);
            $sizeKb = ($file->getSize() ?: 0) / 1024;

            if ($mediaType === EvidenceMediaType::Image && $sizeKb > self::MAX_IMAGE_KB) {
                $validator->errors()->add('file', 'Ukuran file foto maksimal 5 MB.');
            } elseif ($mediaType === EvidenceMediaType::Audio && $sizeKb > self::MAX_AUDIO_KB) {
                $validator->errors()->add('file', 'Ukuran file rekaman suara (audio) maksimal 10 MB.');
            } elseif ($mediaType === EvidenceMediaType::Video && $sizeKb > self::MAX_VIDEO_KB) {
                $validator->errors()->add('file', 'Ukuran file video maksimal 25 MB.');
            }
        });
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'File bukti media wajib diunggah.',
            'file.file' => 'Input bukti harus berupa file yang valid.',
            'file.mimes' => 'Format file tidak didukung. Gunakan foto (jpg, png, webp), video (mp4, webm), atau audio (mp3, wav, ogg, m4a).',
            'file.mimetypes' => 'Tipe MIME file tidak diizinkan demi keamanan.',
            'file.max' => 'Ukuran file melebihi batas maksimal 25 MB.',
            'caption.max' => 'Keterangan bukti maksimal 255 karakter.',
        ];
    }
}
