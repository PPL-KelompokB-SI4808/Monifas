<?php

namespace App\Services\Reporting\ReportEvidence;

use App\Enums\EvidenceMediaType;
use App\Models\Report;
use App\Models\ReportDiscussion;
use App\Models\ReportEvidence;
use App\Models\User;
use App\Services\UsersAndAccess\Users\NotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ReportEvidenceService
{
    /**
     * Private filesystem disk sesuai konfigurasi filesystems.php (root: storage/app/private).
     */
    public const PRIVATE_DISK = 'local';

    /**
     * Direktori penyimpanan bukti media di dalam private disk.
     */
    public const STORAGE_DIR_PREFIX = 'report-evidences';

    protected ReportDiscussionService $discussionService;

    protected ReportEvidenceQueryService $queryService;

    public function __construct(
        protected NotificationService $notificationService,
        ?ReportDiscussionService $discussionService = null,
        ?ReportEvidenceQueryService $queryService = null
    ) {
        $this->discussionService = $discussionService ?? new ReportDiscussionService($notificationService);
        $this->queryService = $queryService ?? new ReportEvidenceQueryService;
    }

    /**
     * Ambil daftar bukti media lintas laporan secara terpaginasi sesuai hak akses viewer.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ReportEvidence>
     */
    public function getPaginatedEvidences(array $filters = [], int $perPage = 12, ?User $viewer = null): LengthAwarePaginator
    {
        return $this->queryService->paginate($filters, $perPage, $viewer);
    }

    /**
     * Ambil seluruh bukti media milik laporan tertentu.
     *
     * @return Collection<int, ReportEvidence>
     */
    public function getEvidencesByReport(Report $report): Collection
    {
        return $report->evidences()
            ->with('uploader')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Simpan file bukti baru ke Private Disk dengan nama ter-hash (NF-RPT-03).
     *
     * @throws InvalidArgumentException
     */
    public function storeEvidence(
        Report $report,
        UploadedFile $file,
        User|int $uploader,
        ?string $caption = null
    ): ReportEvidence {
        $fileAttributes = $this->storeUploadedFile($file, $report->id);
        $uploaderId = $uploader instanceof User ? $uploader->id : $uploader;

        try {
            return DB::transaction(function () use ($report, $uploaderId, $fileAttributes, $caption): ReportEvidence {
                return ReportEvidence::create(array_merge($fileAttributes, [
                    'report_id' => $report->id,
                    'uploaded_by' => $uploaderId,
                    'caption' => $this->normalizeCaption($caption),
                ]));
            });
        } catch (\Throwable $e) {
            Storage::disk(self::PRIVATE_DISK)->delete($fileAttributes['file_path']);
            throw $e;
        }
    }

    /**
     * Perbarui metadata atau ganti file bukti yang sudah ada.
     *
     * @throws InvalidArgumentException
     */
    public function updateEvidence(
        ReportEvidence $evidence,
        ?UploadedFile $newFile = null,
        ?string $caption = null
    ): ReportEvidence {
        $oldPath = $evidence->file_path;
        $newPath = null;
        $updatePayload = ['caption' => $this->normalizeCaption($caption)];

        if ($newFile !== null) {
            $fileAttributes = $this->storeUploadedFile($newFile, $evidence->report_id);
            $newPath = $fileAttributes['file_path'];
            $updatePayload = array_merge($updatePayload, $fileAttributes);
        }

        try {
            $updated = DB::transaction(function () use ($evidence, $updatePayload): ReportEvidence {
                $evidence->update($updatePayload);

                return $evidence->fresh(['uploader', 'report']) ?? $evidence;
            });
        } catch (\Throwable $e) {
            if ($newPath !== null) {
                Storage::disk(self::PRIVATE_DISK)->delete($newPath);
            }
            throw $e;
        }

        if ($newPath !== null && $oldPath !== '' && $oldPath !== $newPath) {
            Storage::disk(self::PRIVATE_DISK)->delete($oldPath);
        }

        return $updated;
    }

    /**
     * Hapus bukti media beserta file fisiknya di Private Disk.
     */
    public function deleteEvidence(ReportEvidence $evidence): bool
    {
        $filePath = $evidence->file_path;

        $deleted = DB::transaction(function () use ($evidence): bool {
            return (bool) $evidence->delete();
        });

        if ($deleted && $filePath !== '') {
            Storage::disk(self::PRIVATE_DISK)->delete($filePath);
        }

        return $deleted;
    }

    /**
     * Bersihkan seluruh file fisik bukti milik suatu laporan dari Private Disk.
     *
     * @param  list<string>  $filePaths
     */
    public static function deleteStoredFiles(array $filePaths): void
    {
        $paths = array_values(array_filter($filePaths, fn (string $path): bool => $path !== ''));

        if ($paths !== []) {
            Storage::disk(self::PRIVATE_DISK)->delete($paths);
        }
    }

    /**
     * Periksa apakah pengguna berhak mengakses bukti media (terisolasi untuk Pelapor, Supervisor, Admin, dan Teknisi terkait).
     */
    public function canAccessEvidence(User $user, Report|ReportEvidence $target): bool
    {
        $report = $target instanceof ReportEvidence ? $target->report : $target;

        return $report instanceof Report && $report->isAccessibleBy($user);
    }

    /**
     * Stream atau unduh file bukti secara terautentikasi dari Private Disk.
     *
     * @throws AuthorizationException
     * @throws NotFoundHttpException
     */
    public function streamEvidence(ReportEvidence $evidence, User $user, bool $download = false): StreamedResponse
    {
        if (! $this->canAccessEvidence($user, $evidence)) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mengakses bukti laporan ini.');
        }

        $disk = Storage::disk(self::PRIVATE_DISK);

        if (! $disk->exists($evidence->file_path)) {
            throw new NotFoundHttpException('File bukti tidak ditemukan di penyimpanan.');
        }

        $safeName = str_replace(['"', '\\', '/', "\r", "\n"], '_', $evidence->original_name);
        $headers = [
            'Content-Type' => $evidence->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($download) {
            return $disk->download($evidence->file_path, $safeName, $headers);
        }

        $headers['Content-Disposition'] = 'inline; filename="'.$safeName.'"';

        return $disk->response($evidence->file_path, $safeName, $headers);
    }

    /**
     * Ambil seluruh pesan diskusi pada suatu tiket laporan secara kronologis.
     *
     * @return Collection<int, ReportDiscussion>
     */
    public function getDiscussionsByReport(Report $report): Collection
    {
        return $this->discussionService->getByReport($report);
    }

    /**
     * Tambahkan pesan baru atau catatan tindak lanjut pada utas diskusi tiket.
     *
     * @throws InvalidArgumentException
     */
    public function storeDiscussion(
        Report $report,
        User|int $author,
        string $message,
        bool $isFollowUpNote = false
    ): ReportDiscussion {
        return $this->discussionService->store($report, $author, $message, $isFollowUpNote);
    }

    /**
     * Perbarui pesan diskusi yang sudah ada.
     *
     * @throws InvalidArgumentException
     */
    public function updateDiscussion(
        ReportDiscussion $discussion,
        string $message,
        ?bool $isFollowUpNote = null
    ): ReportDiscussion {
        return $this->discussionService->update($discussion, $message, $isFollowUpNote);
    }

    /**
     * Hapus pesan diskusi.
     */
    public function deleteDiscussion(ReportDiscussion $discussion): bool
    {
        return $this->discussionService->delete($discussion);
    }

    /**
     * Validate MIME type and persist an uploaded evidence file onto the private disk.
     *
     * @return array{
     *     file_path: string,
     *     original_name: string,
     *     mime_type: string,
     *     media_type: EvidenceMediaType,
     *     file_size: int
     * }
     */
    private function storeUploadedFile(UploadedFile $file, int $reportId): array
    {
        $mimeType = $file->getMimeType() ?? $file->getClientMimeType();
        $mediaType = EvidenceMediaType::fromMimeType($mimeType);

        if ($mediaType === null) {
            throw new InvalidArgumentException('Tipe MIME file bukti tidak didukung.');
        }

        $storedPath = $file->store(self::STORAGE_DIR_PREFIX.'/'.$reportId, self::PRIVATE_DISK);

        if ($storedPath === false) {
            throw new InvalidArgumentException('Gagal menyimpan file bukti ke penyimpanan privat.');
        }

        return [
            'file_path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $mimeType,
            'media_type' => $mediaType,
            'file_size' => $file->getSize() ?: 0,
        ];
    }

    /**
     * Trim optional evidence caption to null when empty.
     */
    private function normalizeCaption(?string $caption): ?string
    {
        return $caption !== null && trim($caption) !== '' ? trim($caption) : null;
    }
}
