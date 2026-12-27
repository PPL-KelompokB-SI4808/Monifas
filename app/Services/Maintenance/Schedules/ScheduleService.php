<?php

namespace App\Services\Maintenance\Schedules;

use App\Enums\AssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\ScheduleInterval;
use App\Models\Assignment;
use App\Models\MaintenanceOfficer;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use App\Services\UsersAndAccess\Users\NotificationService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ScheduleService
{
    public function __construct(protected NotificationService $notificationService) {}

    /**
     * Get paginated maintenance schedules with optional filters.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, MaintenanceSchedule>
     */
    public function paginateSchedules(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $status = $filters['status'] ?? null;
        $due = $filters['due'] ?? null;

        return MaintenanceSchedule::query()
            ->with(['facility.building', 'creator'])
            ->when(isset($filters['facility_id']) && $filters['facility_id'] !== '', function (Builder $query) use ($filters): void {
                $query->where('facility_id', $filters['facility_id']);
            })
            ->when(in_array($status, ['active', 'inactive'], true), function (Builder $query) use ($status): void {
                $query->where('is_active', $status === 'active');
            })
            ->when($due === 'upcoming', function (Builder $query): void {
                $query->where('is_active', true)
                    ->whereBetween('next_due_date', [Carbon::today(), Carbon::today()->addDays(7)]);
            })
            ->when($due === 'overdue', function (Builder $query): void {
                $query->where('is_active', true)
                    ->whereDate('next_due_date', '<', Carbon::today());
            })
            ->orderBy('next_due_date')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Count active schedules due within the given number of days.
     */
    public function countUpcoming(int $days = 7): int
    {
        return MaintenanceSchedule::query()
            ->where('is_active', true)
            ->whereBetween('next_due_date', [Carbon::today(), Carbon::today()->addDays($days)])
            ->count();
    }

    /**
     * Count active schedules that are past their due date.
     */
    public function countOverdue(): int
    {
        return MaintenanceSchedule::query()
            ->where('is_active', true)
            ->whereDate('next_due_date', '<', Carbon::today())
            ->count();
    }

    /**
     * Get schedules assigned to the authenticated officer, including assignment history.
     *
     * @return LengthAwarePaginator<int, MaintenanceSchedule>
     */
    public function paginateOfficerSchedules(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $officerId = MaintenanceOfficer::query()
            ->where('user_id', $user->id)
            ->value('id') ?? 0;

        return MaintenanceSchedule::query()
            ->with([
                'facility',
                'assignments' => function (HasMany $query) use ($officerId): void {
                    $query->where('officer_id', $officerId)
                        ->latest('id');
                },
            ])
            ->whereHas('assignments', function (Builder $query) use ($officerId): void {
                $query->where('officer_id', $officerId);
            })
            ->orderBy('next_due_date')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a maintenance schedule.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSchedule(array $data, User $creator): MaintenanceSchedule
    {
        $intervalType = $this->resolveIntervalType($data['interval_type'] ?? null);

        return MaintenanceSchedule::create([
            ...$data,
            'created_by' => $creator->id,
            'interval_type' => $intervalType,
            'interval_days' => $intervalType->days(),
            'next_due_date' => $data['start_date'],
        ]);
    }

    /**
     * Update a maintenance schedule.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSchedule(MaintenanceSchedule $schedule, array $data): MaintenanceSchedule
    {
        $intervalType = $this->resolveIntervalType($data['interval_type'] ?? null);
        $attributes = [
            ...$data,
            'interval_type' => $intervalType,
            'interval_days' => $intervalType->days(),
        ];

        if ($schedule->last_completed_at === null) {
            $attributes['next_due_date'] = $data['start_date'];
        }

        $schedule->update($attributes);

        return $schedule->refresh();
    }

    /**
     * Calculate the next occurrence after a completion date while preserving the schedule cycle.
     */
    public function calculateNextDueDate(MaintenanceSchedule $schedule, CarbonInterface $completedAt): CarbonInterface
    {
        $nextDueDate = $schedule->next_due_date;

        if ($nextDueDate === null) {
            throw new InvalidArgumentException('Tanggal jatuh tempo jadwal tidak ditemukan.');
        }

        $nextDueDate = Carbon::parse($nextDueDate);
        $intervalType = $this->resolveIntervalType($schedule->interval_type);

        while ($nextDueDate->lessThanOrEqualTo($completedAt)) {
            $nextDueDate = $intervalType->nextDateFrom($nextDueDate);
        }

        return $nextDueDate;
    }

    /**
     * Mark a maintenance schedule as completed and calculate its next due date.
     */
    public function markCompleted(
        MaintenanceSchedule $schedule,
        ?CarbonInterface $completedAt = null
    ): MaintenanceSchedule {
        $completedAt ??= now();
        $nextDueDate = $this->calculateNextDueDate($schedule, $completedAt);
        $attributes = [
            'last_completed_at' => $completedAt,
        ];
        $endDate = $schedule->end_date;

        if ($endDate !== null && $nextDueDate->greaterThan(Carbon::parse($endDate))) {
            $attributes['is_active'] = false;
        } else {
            $attributes['next_due_date'] = $nextDueDate;
        }

        $schedule->update($attributes);

        return $schedule->refresh();
    }

    /**
     * Assign a maintenance schedule to an active officer.
     *
     * @throws InvalidArgumentException
     */
    public function assignToOfficer(
        MaintenanceSchedule $schedule,
        MaintenanceOfficer|int $officer,
        User $assignedBy,
        ?string $instructionNotes = null
    ): Assignment {
        return DB::transaction(function () use ($schedule, $officer, $assignedBy, $instructionNotes): Assignment {
            $lockedSchedule = MaintenanceSchedule::query()
                ->lockForUpdate()
                ->find($schedule->id);

            if ($lockedSchedule === null) {
                throw new InvalidArgumentException('Jadwal pemeliharaan tidak ditemukan.');
            }

            if (! $lockedSchedule->is_active) {
                throw new InvalidArgumentException('Jadwal pemeliharaan tidak aktif dan tidak dapat ditugaskan.');
            }

            $resolvedOfficer = $this->resolveActiveOfficer($officer);
            $hasActiveAssignment = $lockedSchedule->assignments()
                ->whereIn('status', [
                    AssignmentStatus::Assigned->value,
                    AssignmentStatus::Accepted->value,
                    AssignmentStatus::InProgress->value,
                ])
                ->exists();

            if ($hasActiveAssignment) {
                throw new InvalidArgumentException('Jadwal pemeliharaan masih memiliki penugasan aktif.');
            }

            $now = now();
            $nextDueDate = Carbon::parse($lockedSchedule->next_due_date);
            $resolutionDueAt = $nextDueDate->lessThan(Carbon::today())
                ? $now->copy()->addDay()
                : $nextDueDate->endOfDay();

            $assignment = Assignment::create([
                'report_id' => null,
                'maintenance_schedule_id' => $lockedSchedule->id,
                'officer_id' => $resolvedOfficer->id,
                'assigned_by' => $assignedBy->id,
                'status' => AssignmentStatus::Assigned,
                'sla_response_due_at' => $now->copy()->addDay(),
                'sla_resolution_due_at' => $resolutionDueAt,
                'instruction_notes' => $instructionNotes,
            ]);

            $this->notificationService->send(
                user: $resolvedOfficer->user_id,
                type: NotificationType::NewAssignment,
                title: 'Penugasan Pemeliharaan Preventif',
                message: "Jadwal pemeliharaan \"{$lockedSchedule->title}\" telah ditugaskan kepada Anda oleh {$assignedBy->name}.",
            );

            return $assignment;
        });
    }

    /**
     * Soft delete a schedule without assignments, or deactivate it when assignments exist.
     */
    public function deleteOrDeactivate(MaintenanceSchedule $schedule): string
    {
        if ($schedule->assignments()->exists()) {
            $schedule->update(['is_active' => false]);

            return 'deactivated';
        }

        if ($schedule->delete() === false) {
            throw new RuntimeException('Jadwal pemeliharaan gagal dihapus.');
        }

        return 'deleted';
    }

    /**
     * Toggle whether a maintenance schedule is active.
     */
    public function toggleActive(MaintenanceSchedule $schedule): MaintenanceSchedule
    {
        $schedule->is_active = ! $schedule->is_active;

        if (! $schedule->save()) {
            throw new RuntimeException('Status jadwal pemeliharaan gagal diubah.');
        }

        return $schedule->refresh();
    }

    private function resolveActiveOfficer(MaintenanceOfficer|int $officer): MaintenanceOfficer
    {
        $officerId = $officer instanceof MaintenanceOfficer ? $officer->id : $officer;
        $resolvedOfficer = MaintenanceOfficer::query()->find($officerId);

        if ($resolvedOfficer === null) {
            throw new InvalidArgumentException('Petugas yang dipilih tidak ditemukan.');
        }

        if (! $resolvedOfficer->is_active) {
            throw new InvalidArgumentException('Petugas yang dipilih tidak aktif dan tidak dapat menerima penugasan.');
        }

        return $resolvedOfficer;
    }

    private function resolveIntervalType(mixed $intervalType): ScheduleInterval
    {
        if ($intervalType instanceof ScheduleInterval) {
            return $intervalType;
        }

        if (is_string($intervalType)) {
            $resolvedInterval = ScheduleInterval::tryFrom($intervalType);

            if ($resolvedInterval !== null) {
                return $resolvedInterval;
            }
        }

        throw new InvalidArgumentException('Interval jadwal pemeliharaan tidak valid.');
    }
}
