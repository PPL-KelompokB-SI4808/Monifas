<?php

namespace App\Http\Controllers\Reporting\ReportEvidence;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reporting\ReportEvidence\StoreReportEvidenceRequest;
use App\Http\Requests\Reporting\ReportEvidence\UpdateReportEvidenceRequest;
use App\Models\Report;
use App\Models\ReportEvidence;
use App\Services\Reporting\ReportEvidence\ReportEvidenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportEvidenceController extends Controller
{
    public function __construct(
        protected ReportEvidenceService $evidenceService
    ) {}

    /**
     * Display a listing of evidences for a report.
     */
    public function index(Report $report, Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user === null || ! $this->evidenceService->canAccessEvidence($user, $report)) {
            abort(403, 'Anda tidak memiliki izin untuk melihat bukti laporan ini.');
        }

        $evidences = $this->evidenceService->getEvidencesByReport($report);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $evidences->map(fn (ReportEvidence $evidence): array => [
                    'id' => $evidence->id,
                    'original_name' => $evidence->original_name,
                    'mime_type' => $evidence->mime_type,
                    'media_type' => $evidence->media_type->value,
                    'media_label' => $evidence->media_type->label(),
                    'file_size' => $evidence->file_size,
                    'caption' => $evidence->caption,
                    'stream_url' => route('reporting.report-evidence.stream', $evidence),
                    'download_url' => route('reporting.report-evidence.stream', ['report_evidence' => $evidence, 'download' => 1]),
                    'uploaded_by' => $evidence->uploader?->name,
                    'created_at' => $evidence->created_at?->toIso8601String(),
                ]),
            ]);
        }

        return redirect()->route('reporting.reports.show', $report);
    }

    /**
     * Store a newly uploaded evidence file in Private Disk.
     */
    public function store(StoreReportEvidenceRequest $request, Report $report): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $file = $request->file('file');

        if ($user === null || $file === null) {
            abort(400, 'File bukti wajib disertakan.');
        }

        $evidence = $this->evidenceService->storeEvidence(
            report: $report,
            file: $file,
            uploader: $user,
            caption: $request->input('caption'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Bukti media berhasil diunggah.',
                'data' => [
                    'id' => $evidence->id,
                    'original_name' => $evidence->original_name,
                    'mime_type' => $evidence->mime_type,
                    'media_type' => $evidence->media_type->value,
                    'media_label' => $evidence->media_type->label(),
                    'file_size' => $evidence->file_size,
                    'caption' => $evidence->caption,
                    'stream_url' => route('reporting.report-evidence.stream', $evidence),
                    'download_url' => route('reporting.report-evidence.stream', ['report_evidence' => $evidence, 'download' => 1]),
                ],
            ], 201);
        }

        return redirect()
            ->route('reporting.reports.show', $report)
            ->with('success', 'Bukti media berhasil diunggah ke penyimpanan aman.');
    }

    /**
     * Stream or download an evidence file securely for authorized users.
     */
    public function show(ReportEvidence $reportEvidence, Request $request): StreamedResponse
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        return $this->evidenceService->streamEvidence(
            evidence: $reportEvidence,
            user: $user,
            download: $request->boolean('download'),
        );
    }

    /**
     * Update evidence metadata or replace file.
     */
    public function update(UpdateReportEvidenceRequest $request, ReportEvidence $reportEvidence): JsonResponse|RedirectResponse
    {
        $evidence = $this->evidenceService->updateEvidence(
            evidence: $reportEvidence,
            newFile: $request->file('file'),
            caption: $request->input('caption'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Bukti media berhasil diperbarui.',
                'data' => [
                    'id' => $evidence->id,
                    'caption' => $evidence->caption,
                ],
            ]);
        }

        return redirect()
            ->route('reporting.reports.show', $reportEvidence->report_id)
            ->with('success', 'Bukti media berhasil diperbarui.');
    }

    /**
     * Remove an evidence record and delete its physical file.
     */
    public function destroy(ReportEvidence $reportEvidence, Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (
            $user === null
            || (! $user->hasPermission(Permission::ReportingReportsManageAll) && (int) $reportEvidence->uploaded_by !== (int) $user->id)
        ) {
            abort(403, 'Anda tidak memiliki hak untuk menghapus bukti media ini.');
        }

        $reportId = $reportEvidence->report_id;
        $this->evidenceService->deleteEvidence($reportEvidence);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Bukti media berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('reporting.reports.show', $reportId)
            ->with('success', 'Bukti media berhasil dihapus.');
    }
}
