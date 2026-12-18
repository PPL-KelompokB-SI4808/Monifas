<?php

namespace App\Services\Reporting\ReportEvidence;

use App\Enums\NotificationType;
use App\Models\Report;
use App\Models\ReportDiscussion;
use App\Models\User;
use App\Services\UsersAndAccess\Users\NotificationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

class ReportDiscussionService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Ambil seluruh pesan diskusi pada suatu tiket laporan secara kronologis.
     *
     * @return Collection<int, ReportDiscussion>
     */
    public function getByReport(Report $report): Collection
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
    public function store(
        Report $report,
        User|int $author,
        string $message,
        bool $isFollowUpNote = false
    ): ReportDiscussion {
        $trimmedMessage = $this->normalizeMessage($message);
        $authorId = $author instanceof User ? $author->id : $author;

        return DB::transaction(function () use ($report, $authorId, $trimmedMessage, $isFollowUpNote): ReportDiscussion {
            $discussion = ReportDiscussion::create([
                'report_id' => $report->id,
                'user_id' => $authorId,
                'message' => $trimmedMessage,
                'is_follow_up_note' => $isFollowUpNote,
            ]);

            $this->notifyReporter($report, $authorId, $isFollowUpNote);

            return $discussion->fresh(['user.role']) ?? $discussion;
        });
    }

    /**
     * Perbarui pesan diskusi yang sudah ada.
     *
     * @throws InvalidArgumentException
     */
    public function update(
        ReportDiscussion $discussion,
        string $message,
        ?bool $isFollowUpNote = null
    ): ReportDiscussion {
        $trimmedMessage = $this->normalizeMessage($message);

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
    public function delete(ReportDiscussion $discussion): bool
    {
        return DB::transaction(function () use ($discussion): bool {
            return (bool) $discussion->delete();
        });
    }

    /**
     * Trim and validate a non-empty discussion message.
     */
    private function normalizeMessage(string $message): string
    {
        $trimmed = trim($message);

        if ($trimmed === '') {
            throw new InvalidArgumentException('Pesan diskusi wajib diisi.');
        }

        return $trimmed;
    }

    /**
     * Notify the report owner when someone else posts a discussion message.
     */
    private function notifyReporter(Report $report, int $authorId, bool $isFollowUpNote): void
    {
        if ($report->reporter_id === null || (int) $report->reporter_id === $authorId) {
            return;
        }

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
}
