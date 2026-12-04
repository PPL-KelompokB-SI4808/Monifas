<?php

namespace App\Services\Reporting\ReportEvidence;

use App\Enums\EvidenceMediaType;
use App\Enums\NotificationType;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\ReportDiscussion;
use App\Models\ReportEvidence;
use App\Models\User;
use App\Services\UsersAndAccess\Users\NotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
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

    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Ambil daftar bukti media lintas laporan secara terpaginasi sesuai hak akses viewer.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ReportEvidence>
     */
    public function getPaginatedEvidences(array $filters = [], int $perPage = 12, ?User $viewer = null): LengthAwarePaginator
    {
        return ReportEvidence::query()
            ->with(['report.reporter', 'uploader'])
            ->when(true, function (Builder $query) use ($viewer): void {
                if (! $viewer instanceof User || ! $viewer->is_active) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                if (
                    $viewer->hasPermission(Permission::ReportingReportsViewAll)
                    || $viewer->hasPermission(Permission::ReportingReportsManageAll)
                    || $viewer->hasRole(UserRole::Admin)
                    || $viewer->hasRole(UserRole::Supervisor)
                ) {
                    return;
                }

                if ($viewer->hasRole(UserRole::Technician)) {
                    $officerId = $viewer->maintenanceOfficer?->id;

                    if ($officerId === null) {
                        $query->whereRaw('1 = 0');

                        return;
                    }

                    $query->whereHas('report', function (Builder $rq) use ($officerId): void {
                        $rq->whereHas('assignments', fn (Builder $aq) => $aq->where('officer_id', $officerId))
                            ->orWhereHas('repairs', fn (Builder $rpq) => $rpq->where('officer_id', $officerId));
                    });

                    return;
                }

                $query->whereHas('report', fn (Builder $rq) => $rq->where('reporter_id', $viewer->id));
            })
            ->when($filters['search'] ?? null, function (Builder $query, mixed $search): void {
                $term = trim((string) $search);
                if ($term === '') {
                    return;
                }

                $query->where(function (Builder $q) use ($term): void {
                    $q->where('original_name', 'like', "%{$term}%")
                        ->orWhere('caption', 'like', "%{$term}%")
                        ->orWhereHas('report', function (Builder $rq) use ($term): void {
                            $rq->where('ticket_number', 'like', "%{$term}%")
                                ->orWhere('title', 'like', "%{$term}%");
                        });
                });
            })
            ->when($filters['media_type'] ?? null, function (Builder $query, mixed $mediaType): void {
                $enum = EvidenceMediaType::tryFrom((string) $mediaType);
                if ($enum !== null) {
                    $query->where('media_type', $enum->value);
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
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
        $mimeType = (string) ($file->getMimeType() ?? $file->getClientMimeType() ?? '');
        $mediaType = EvidenceMediaType::fromMimeType($mimeType);

        if ($mediaType === null) {
            throw new InvalidArgumentException('Tipe MIME file bukti tidak didukung.');
        }

        $uploaderId = $uploader instanceof User ? $uploader->id : $uploader;
        $directory = self::STORAGE_DIR_PREFIX.'/'.$report->id;
        $storedPath = $file->store($directory, self::PRIVATE_DISK);

        if ($storedPath === false) {
            throw new InvalidArgumentException('Gagal menyimpan file bukti ke penyimpanan privat.');
        }

        try {
            return DB::transaction(function () use ($report, $uploaderId, $storedPath, $file, $mimeType, $mediaType, $caption): ReportEvidence {
                return ReportEvidence::create([
                    'report_id' => $report->id,
                    'uploaded_by' => $uploaderId,
                    'file_path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $mimeType,
                    'media_type' => $mediaType,
                    'file_size' => $file->getSize() ?: 0,
                    'caption' => $caption !== null && trim($caption) !== '' ? trim($caption) : null,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::PRIVATE_DISK)->delete($storedPath);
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
        $updatePayload = [
            'caption' => $caption !== null && trim($caption) !== '' ? trim($caption) : null,
        ];

        if ($newFile !== null) {
            $mimeType = (string) ($newFile->getMimeType() ?? $newFile->getClientMimeType() ?? '');
            $mediaType = EvidenceMediaType::fromMimeType($mimeType);

            if ($mediaType === null) {
                throw new InvalidArgumentException('Tipe MIME file bukti tidak didukung.');
            }

            $directory = self::STORAGE_DIR_PREFIX.'/'.$evidence->report_id;
            $storedPath = $newFile->store($directory, self::PRIVATE_DISK);

            if ($storedPath === false) {
                throw new InvalidArgumentException('Gagal menyimpan file bukti baru ke penyimpanan privat.');
            }

            $newPath = $storedPath;
            $updatePayload['file_path'] = $newPath;
            $updatePayload['original_name'] = $newFile->getClientOriginalName();
            $updatePayload['mime_type'] = $mimeType;
            $updatePayload['media_type'] = $mediaType;
            $updatePayload['file_size'] = $newFile->getSize() ?: 0;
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
        $paths = array_values(array_filter($filePaths, fn (mixed $path): bool => is_string($path) && $path !== ''));

        if ($paths !== []) {
            Storage::disk(self::PRIVATE_DISK)->delete($paths);
        }
    }

    /**
     * Periksa apakah pengguna berhak mengakses bukti media (terisolasi untuk Pelapor, Supervisor, Admin, dan Teknisi terkait).
     */
    public function canAccessEvidence(User $user, Report|ReportEvidence $target): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $report = $target instanceof ReportEvidence ? $target->report : $target;

        if (! $report instanceof Report) {
            return false;
        }

        if (
            $user->hasPermission(Permission::ReportingReportsViewAll)
            || $user->hasPermission(Permission::ReportingReportsManageAll)
            || $user->hasRole(UserRole::Admin)
            || $user->hasRole(UserRole::Supervisor)
        ) {
            return true;
        }

        if ($report->reporter_id !== null && (int) $report->reporter_id === (int) $user->id) {
            return true;
        }

        if ($user->hasRole(UserRole::Technician)) {
            $officerId = $user->maintenanceOfficer?->id;

            if ($officerId === null) {
                return false;
            }

            return $report->assignments()->where('officer_id', $officerId)->exists()
                || $report->repairs()->where('officer_id', $officerId)->exists();
        }

        return false;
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

        if ($download) {
            return $disk->download($evidence->file_path, $safeName, [
                'Content-Type' => $evidence->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->response($evidence->file_path, $safeName, [
            'Content-Type' => $evidence->mime_type,
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Ambil seluruh pesan diskusi pada suatu tiket laporan secara kronologis.
     *
     * @return Collection<int, ReportDiscussion>
     */
    public function getDiscussionsByReport(Report $report): Collection
    {
        return $report->discussions()
            ->with('user.role')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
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
        $trimmedMessage = trim($message);

        if ($trimmedMessage === '') {
            throw new InvalidArgumentException('Pesan diskusi wajib diisi.');
        }

        $authorId = $author instanceof User ? $author->id : $author;

        return DB::transaction(function () use ($report, $authorId, $trimmedMessage, $isFollowUpNote): ReportDiscussion {
            $discussion = ReportDiscussion::create([
                'report_id' => $report->id,
                'user_id' => $authorId,
                'message' => $trimmedMessage,
                'is_follow_up_note' => $isFollowUpNote,
            ]);

            if ($report->reporter_id !== null && (int) $report->reporter_id !== (int) $authorId) {
                $actionUrl = Route::has('reporting.reports.show')
                    ? route('reporting.reports.show', $report)
                    : null;

                $this->notificationService->send(
                    user: $report->reporter_id,
                    type: NotificationType::ReportStatusChanged,
                    title: $isFollowUpNote ? 'Catatan Tindak Lanjut Baru' : 'Komentar Baru pada Laporan',
                    message: "Ada pembaruan diskusi pada laporan #{$report->ticket_number}.",
                    actionUrl: $actionUrl,
                );
            }

            return $discussion->fresh(['user.role']) ?? $discussion;
        });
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
        $trimmedMessage = trim($message);

        if ($trimmedMessage === '') {
            throw new InvalidArgumentException('Pesan diskusi wajib diisi.');
        }

        return DB::transaction(function () use ($discussion, $trimmedMessage, $isFollowUpNote): ReportDiscussion {
            $payload = ['message' => $trimmedMessage];

            if ($isFollowUpNote !== null) {
                $payload['is_follow_up_note'] = $isFollowUpNote;
            }

            $discussion->update($payload);

            return $discussion->fresh(['user.role']) ?? $discussion;
        });
    }

    /**
     * Hapus pesan diskusi.
     */
    public function deleteDiscussion(ReportDiscussion $discussion): bool
    {
        return DB::transaction(function () use ($discussion): bool {
            return (bool) $discussion->delete();
        });
    }
}
