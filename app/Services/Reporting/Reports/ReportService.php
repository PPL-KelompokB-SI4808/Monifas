<?php

namespace App\Services\Reporting\Reports;

use App\DTOs\Reporting\ReportData;
use App\Enums\NotificationType;
use App\Enums\Permission;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\User;
use App\Services\Reporting\ReportEvidence\ReportEvidenceService;
use App\Services\UsersAndAccess\Users\NotificationService;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

class ReportService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Generate unique automatic ticket number with format: MNF-YYYYMMDD-XXXX using Carbon.
     */
    public function generateTicketNumber(?Carbon $date = null): string
    {
        $carbonDate = $date ?? Carbon::now();
        $datePrefix = 'MNF-'.$carbonDate->format('Ymd').'-';

        $lastTicket = Report::query()
            ->where('ticket_number', 'like', $datePrefix.'%')
            ->orderByDesc('ticket_number')
            ->value('ticket_number');

        $nextSequence = 1;
        if ($lastTicket && preg_match('/^'.preg_quote($datePrefix, '/').'(\d{4})$/', $lastTicket, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        $ticketNumber = $datePrefix.sprintf('%04d', $nextSequence);

        while (Report::query()->where('ticket_number', $ticketNumber)->exists()) {
            $nextSequence++;
            $ticketNumber = $datePrefix.sprintf('%04d', $nextSequence);
        }

        return $ticketNumber;
    }

    /**
     * Store a new report safely inside a database transaction.
     */
    public function store(ReportData $dto, User|int $reporter): Report
    {
        return DB::transaction(function () use ($dto, $reporter) {
            $reporterId = $reporter instanceof User ? $reporter->id : $reporter;
            $ticketNumber = $this->generateTicketNumber();

            $attributes = $dto->toArray();
            $attributes['ticket_number'] = $ticketNumber;
            $attributes['reporter_id'] = $reporterId;
            $attributes['status'] = ReportStatus::Pending->value;
            $attributes['verified_by'] = null;
            $attributes['verified_at'] = null;
            $attributes['rejection_reason'] = null;
            $attributes['completed_at'] = null;

            return Report::create($attributes);
        });
    }

    /**
     * Update an existing pending report.
     *
     * @throws InvalidArgumentException
     */
    public function update(Report $report, ReportData $dto): Report
    {
        if ($report->status !== ReportStatus::Pending) {
            throw new InvalidArgumentException('Hanya laporan berstatus menunggu verifikasi (Pending) yang dapat diperbarui.');
        }

        return DB::transaction(function () use ($report, $dto) {
            $attributes = $dto->toArray();
            unset($attributes['ticket_number'], $attributes['status']);

            $report->update($attributes);

            return $report->fresh(['reporter', 'location', 'building', 'room', 'facility', 'damageCategory', 'priority']);
        });
    }

    /**
     * Supervisor verification: Approve (Verify) report and adjust SLA priority if specified.
     *
     * @throws InvalidArgumentException
     */
    public function verify(Report $report, User|int $supervisor, ?int $adjustedPriorityId = null): Report
    {
        if ($report->status !== ReportStatus::Pending) {
            throw new InvalidArgumentException('Hanya laporan berstatus menunggu verifikasi yang dapat disetujui.');
        }

        if ($adjustedPriorityId !== null) {
            $priorityExists = ReportPriority::query()->where('id', $adjustedPriorityId)->exists();
            if (! $priorityExists) {
                throw new InvalidArgumentException('Prioritas SLA yang dipilih tidak valid.');
            }
        }

        return DB::transaction(function () use ($report, $supervisor, $adjustedPriorityId) {
            $supervisorId = $supervisor instanceof User ? $supervisor->id : $supervisor;

            $updateData = [
                'status' => ReportStatus::Verified,
                'verified_by' => $supervisorId,
                'verified_at' => Carbon::now(),
                'rejection_reason' => null,
            ];

            if ($adjustedPriorityId !== null) {
                $updateData['priority_id'] = $adjustedPriorityId;
            }

            $report->update($updateData);

            $actionUrl = Route::has('reporting.reports.show')
                ? route('reporting.reports.show', $report)
                : null;

            $this->notificationService->send(
                user: $report->reporter_id,
                type: NotificationType::ReportStatusChanged,
                title: 'Laporan Diverifikasi',
                message: "Laporan kerusakan #{$report->ticket_number} telah diverifikasi oleh supervisor.",
                actionUrl: $actionUrl,
            );

            return $report->fresh(['reporter', 'location', 'building', 'room', 'facility', 'damageCategory', 'priority', 'verifiedBy']);
        });
    }

    /**
     * Supervisor verification: Reject report with reason and notify the reporter.
     *
     * @throws InvalidArgumentException
     */
    public function reject(Report $report, User|int $supervisor, string $rejectionReason): Report
    {
        if ($report->status !== ReportStatus::Pending) {
            throw new InvalidArgumentException('Hanya laporan berstatus menunggu verifikasi yang dapat ditolak.');
        }

        $trimmedReason = trim($rejectionReason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('Alasan penolakan laporan wajib diisi.');
        }

        return DB::transaction(function () use ($report, $supervisor, $trimmedReason) {
            $supervisorId = $supervisor instanceof User ? $supervisor->id : $supervisor;

            $report->update([
                'status' => ReportStatus::Rejected,
                'verified_by' => $supervisorId,
                'verified_at' => Carbon::now(),
                'rejection_reason' => $trimmedReason,
            ]);

            $actionUrl = Route::has('reporting.reports.show')
                ? route('reporting.reports.show', $report)
                : null;

            $this->notificationService->send(
                user: $report->reporter_id,
                type: NotificationType::ReportStatusChanged,
                title: 'Laporan Ditolak',
                message: "Laporan kerusakan #{$report->ticket_number} ditolak: {$trimmedReason}",
                actionUrl: $actionUrl,
            );

            return $report->fresh(['reporter', 'location', 'building', 'room', 'facility', 'damageCategory', 'priority', 'verifiedBy']);
        });
    }

    /**
     * Generic handler for supervisor verification from request inputs.
     *
     * @throws InvalidArgumentException
     */
    public function handleVerification(
        Report $report,
        User|int $supervisor,
        string $action,
        ?string $rejectionReason = null,
        ?int $adjustedPriorityId = null
    ): Report {
        return match (strtolower(trim($action))) {
            'verify', 'approve' => $this->verify($report, $supervisor, $adjustedPriorityId),
            'reject' => $this->reject($report, $supervisor, (string) $rejectionReason),
            default => throw new InvalidArgumentException("Aksi verifikasi '{$action}' tidak dikenal."),
        };
    }

    /**
     * Delete an unverified (Pending) report safely.
     *
     * @throws InvalidArgumentException
     */
    public function delete(Report $report): bool
    {
        if ($report->status !== ReportStatus::Pending) {
            throw new InvalidArgumentException('Hanya laporan berstatus menunggu verifikasi (Pending) yang dapat dihapus.');
        }

        /** @var list<string> $evidencePaths */
        $evidencePaths = $report->evidences()->pluck('file_path')->all();

        $deleted = DB::transaction(function () use ($report) {
            return (bool) $report->delete();
        });

        if ($deleted) {
            ReportEvidenceService::deleteStoredFiles($evidencePaths);
        }

        return $deleted;
    }

    /**
     * Get paginated list of reports with filters and optional role-based visibility scoping.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Report>
     */
    public function getPaginatedList(array $filters = [], int $perPage = 10, ?User $viewer = null): LengthAwarePaginator
    {
        return Report::query()
            ->with(['reporter', 'location', 'building', 'room', 'facility', 'damageCategory', 'priority', 'verifiedBy'])
            ->when($viewer instanceof User && ! $viewer->hasPermission(Permission::ReportingReportsViewAll), function (Builder $query) use ($viewer): void {
                if ($viewer->hasRole(UserRole::Technician)) {
                    $officerId = $viewer->maintenanceOfficer?->id;

                    if ($officerId === null) {
                        $query->whereRaw('1 = 0');

                        return;
                    }

                    $query->where(function (Builder $q) use ($officerId): void {
                        $q->whereHas('assignments', fn (Builder $aq) => $aq->where('officer_id', $officerId))
                            ->orWhereHas('repairs', fn (Builder $rq) => $rq->where('officer_id', $officerId));
                    });

                    return;
                }

                $query->where('reporter_id', $viewer->id);
            })
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $search = trim((string) $search);
                $query->where(function (Builder $q) use ($search) {
                    $q->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when(isset($filters['priority_id']) && $filters['priority_id'] !== '', function (Builder $query) use ($filters) {
                $query->where('priority_id', $filters['priority_id']);
            })
            ->when(isset($filters['location_id']) && $filters['location_id'] !== '', function (Builder $query) use ($filters) {
                $query->where('location_id', $filters['location_id']);
            })
            ->when(isset($filters['building_id']) && $filters['building_id'] !== '', function (Builder $query) use ($filters) {
                $query->where('building_id', $filters['building_id']);
            })
            ->when(isset($filters['damage_category_id']) && $filters['damage_category_id'] !== '', function (Builder $query) use ($filters) {
                $query->where('damage_category_id', $filters['damage_category_id']);
            })
            ->when(isset($filters['reporter_id']) && $filters['reporter_id'] !== '', function (Builder $query) use ($filters) {
                $query->where('reporter_id', $filters['reporter_id']);
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Find a report by its ID.
     */
    public function findById(int $id): ?Report
    {
        return Report::query()
            ->with(['reporter', 'location', 'building', 'room', 'facility', 'damageCategory', 'priority', 'verifiedBy', 'repairs'])
            ->find($id);
    }

    /**
     * Find a report by its ticket number.
     */
    public function findByTicketNumber(string $ticketNumber): ?Report
    {
        return Report::query()
            ->with(['reporter', 'location', 'building', 'room', 'facility', 'damageCategory', 'priority', 'verifiedBy', 'repairs'])
            ->where('ticket_number', trim($ticketNumber))
            ->first();
    }

    /**
     * Store a new public report from a guest (no authenticated user required).
     * Uses the lowest-urgency active priority automatically.
     * Sends a SystemAlert notification to all Admin and Supervisor users.
     *
     * @param  array<string, mixed>  $data  Validated data from PublicReportRequest
     */
    public function storePublic(array $data): Report
    {
        return DB::transaction(function () use ($data) {
            $ticketNumber = $this->generateTicketNumber();

            // Gunakan prioritas terendah (urutan terakhir) secara otomatis
            $defaultPriority = ReportPriority::query()
                ->where('is_active', true)
                ->orderedByUrgency()
                ->orderByDesc('sort_order')
                ->first();

            $priorityId = $defaultPriority?->id;

            $report = Report::create([
                'ticket_number' => $ticketNumber,
                'reporter_id' => null,
                'reporter_name' => trim((string) ($data['reporter_name'] ?? '')),
                'reporter_phone' => trim((string) ($data['reporter_phone'] ?? '')),
                'location_id' => (int) $data['location_id'],
                'building_id' => (int) $data['building_id'],
                'room_id' => isset($data['room_id']) && $data['room_id'] !== '' ? (int) $data['room_id'] : null,
                'facility_id' => (int) $data['facility_id'],
                'damage_category_id' => (int) $data['damage_category_id'],
                'priority_id' => $priorityId,
                'title' => trim((string) ($data['title'] ?? '')),
                'description' => trim((string) ($data['description'] ?? '')),
                'status' => ReportStatus::Pending->value,
                'verified_by' => null,
                'verified_at' => null,
                'rejection_reason' => null,
                'completed_at' => null,
            ]);

            $this->notifyAdminsAndSupervisors($report);

            return $report;
        });
    }

    /**
     * Send a SystemAlert notification about a new public report
     * to all active Admin and Supervisor users.
     */
    protected function notifyAdminsAndSupervisors(Report $report): void
    {
        $actionUrl = Route::has('reporting.reports.show')
            ? route('reporting.reports.show', $report)
            : null;

        $adminRole = UserRole::Admin->value;
        $supervisorRole = UserRole::Supervisor->value;

        $recipients = User::query()
            ->whereHas('role', fn (Builder $q) => $q->whereIn('slug', [$adminRole, $supervisorRole]))
            ->where('is_active', true)
            ->get();

        foreach ($recipients as $recipient) {
            $this->notificationService->send(
                user: $recipient,
                type: NotificationType::SystemAlert,
                title: 'Laporan Publik Masuk',
                message: "Laporan baru #{$report->ticket_number} dari {$report->reporter_name} menunggu verifikasi.",
                actionUrl: $actionUrl,
            );
        }
    }
}
