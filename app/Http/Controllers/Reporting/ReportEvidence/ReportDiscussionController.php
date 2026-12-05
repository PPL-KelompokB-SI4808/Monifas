<?php

namespace App\Http\Controllers\Reporting\ReportEvidence;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reporting\ReportEvidence\StoreReportDiscussionRequest;
use App\Http\Requests\Reporting\ReportEvidence\UpdateReportDiscussionRequest;
use App\Models\Report;
use App\Models\ReportDiscussion;
use App\Services\Reporting\ReportEvidence\ReportEvidenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportDiscussionController extends Controller
{
    public function __construct(
        protected ReportEvidenceService $evidenceService
    ) {}

    /**
     * Store a new discussion message or follow-up note on a report ticket.
     */
    public function store(StoreReportDiscussionRequest $request, Report $report): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $discussion = $this->evidenceService->storeDiscussion(
            report: $report,
            author: $user,
            message: (string) $request->input('message'),
            isFollowUpNote: $request->boolean('is_follow_up_note'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan diskusi berhasil dikirim.',
                'data' => [
                    'id' => $discussion->id,
                    'message' => $discussion->message,
                    'is_follow_up_note' => $discussion->is_follow_up_note,
                    'user_name' => $discussion->user?->name,
                    'created_at' => $discussion->created_at?->toIso8601String(),
                ],
            ], 201);
        }

        return redirect()
            ->route('reporting.reports.show', $report)
            ->with('success', 'Pesan diskusi berhasil ditambahkan.');
    }

    /**
     * Update an existing discussion message.
     */
    public function update(UpdateReportDiscussionRequest $request, ReportDiscussion $reportDiscussion): JsonResponse|RedirectResponse
    {
        $discussion = $this->evidenceService->updateDiscussion(
            discussion: $reportDiscussion,
            message: (string) $request->input('message'),
            isFollowUpNote: $request->has('is_follow_up_note') ? $request->boolean('is_follow_up_note') : null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan diskusi berhasil diperbarui.',
                'data' => [
                    'id' => $discussion->id,
                    'message' => $discussion->message,
                    'is_follow_up_note' => $discussion->is_follow_up_note,
                ],
            ]);
        }

        return redirect()
            ->route('reporting.reports.show', $reportDiscussion->report_id)
            ->with('success', 'Pesan diskusi berhasil diperbarui.');
    }

    /**
     * Delete a discussion message.
     */
    public function destroy(ReportDiscussion $reportDiscussion, Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (
            $user === null
            || (! $user->hasPermission(Permission::ReportingReportsManageAll) && (int) $reportDiscussion->user_id !== (int) $user->id)
        ) {
            abort(403, 'Anda tidak memiliki hak untuk menghapus pesan diskusi ini.');
        }

        $reportId = $reportDiscussion->report_id;
        $this->evidenceService->deleteDiscussion($reportDiscussion);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan diskusi berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('reporting.reports.show', $reportId)
            ->with('success', 'Pesan diskusi berhasil dihapus.');
    }
}
