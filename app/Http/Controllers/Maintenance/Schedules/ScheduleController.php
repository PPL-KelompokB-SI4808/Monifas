<?php

namespace App\Http\Controllers\Maintenance\Schedules;

use App\Enums\ScheduleInterval;
use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\Schedules\AssignScheduleRequest;
use App\Http\Requests\Maintenance\Schedules\StoreScheduleRequest;
use App\Http\Requests\Maintenance\Schedules\UpdateScheduleRequest;
use App\Models\Facility;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use App\Services\Maintenance\Officers\OfficerService;
use App\Services\Maintenance\Schedules\ScheduleService;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(
        protected ScheduleService $scheduleService,
        protected OfficerService $officerService,
    ) {}

    public function index(Request $request): View
    {
        $schedules = $this->scheduleService->paginateSchedules([
            'due' => $request->query('due'),
            'status' => $request->query('status'),
            'facility_id' => $request->query('facility_id'),
        ]);
        $upcomingCount = $this->scheduleService->countUpcoming();
        $overdueCount = $this->scheduleService->countOverdue();
        $facilities = $this->getFacilities(activeOnly: false);

        return view('pages.dashboard.maintenance.schedules.index', compact(
            'schedules',
            'upcomingCount',
            'overdueCount',
            'facilities',
        ));
    }

    public function create(): View
    {
        $facilities = $this->getFacilities();
        $intervals = ScheduleInterval::cases();

        return view('pages.dashboard.maintenance.schedules.create', compact('facilities', 'intervals'));
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $creator = $request->user();
        if (! $creator instanceof User) {
            abort(401);
        }

        try {
            $schedule = $this->scheduleService->createSchedule($request->validated(), $creator);
        } catch (Exception $exception) {
            return $this->backWithError($exception);
        }

        return redirect()
            ->route('maintenance.schedules.show', $schedule)
            ->with('status', 'Jadwal pemeliharaan berhasil dibuat.');
    }

    public function show(MaintenanceSchedule $schedule): View
    {
        $schedule->load('facility.building');
        $assignments = $schedule->assignments()
            ->with('officer.user')
            ->latest('id')
            ->get();
        $officers = $this->officerService->getAllOfficers()
            ->where('is_active', true)
            ->values();

        return view('pages.dashboard.maintenance.schedules.show', compact('schedule', 'assignments', 'officers'));
    }

    public function edit(MaintenanceSchedule $schedule): View
    {
        $facilities = $this->getFacilities();
        $intervals = ScheduleInterval::cases();

        return view('pages.dashboard.maintenance.schedules.edit', compact('schedule', 'facilities', 'intervals'));
    }

    public function update(UpdateScheduleRequest $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        try {
            $schedule = $this->scheduleService->updateSchedule($schedule, $request->validated());
        } catch (Exception $exception) {
            return $this->backWithError($exception);
        }

        return redirect()
            ->route('maintenance.schedules.show', $schedule)
            ->with('status', 'Jadwal pemeliharaan berhasil diperbarui.');
    }

    public function assign(AssignScheduleRequest $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        $assignedBy = $request->user();
        if (! $assignedBy instanceof User) {
            abort(401);
        }

        $instructionNotes = $request->validated('instruction_notes');

        try {
            $this->scheduleService->assignToOfficer(
                schedule: $schedule,
                officer: $request->integer('officer_id'),
                assignedBy: $assignedBy,
                instructionNotes: is_string($instructionNotes) ? $instructionNotes : null,
            );
        } catch (Exception $exception) {
            return $this->backWithError($exception);
        }

        return redirect()
            ->route('maintenance.schedules.show', $schedule)
            ->with('status', 'Jadwal berhasil ditugaskan kepada petugas.');
    }

    public function toggleActive(MaintenanceSchedule $schedule): RedirectResponse
    {
        try {
            $schedule = $this->scheduleService->toggleActive($schedule);
        } catch (Exception $exception) {
            return $this->backWithError($exception);
        }

        return back()->with(
            'status',
            $schedule->is_active
                ? 'Jadwal pemeliharaan berhasil diaktifkan.'
                : 'Jadwal pemeliharaan berhasil dinonaktifkan.',
        );
    }

    public function destroy(MaintenanceSchedule $schedule): RedirectResponse
    {
        try {
            $result = $this->scheduleService->deleteOrDeactivate($schedule);
        } catch (Exception $exception) {
            return $this->backWithError($exception);
        }

        $message = $result === 'deleted'
            ? 'Jadwal pemeliharaan berhasil dihapus.'
            : 'Jadwal memiliki riwayat penugasan sehingga dinonaktifkan.';

        return redirect()
            ->route('maintenance.schedules.index')
            ->with('status', $message);
    }

    /**
     * @return Collection<int, Facility>
     */
    private function getFacilities(bool $activeOnly = true): Collection
    {
        return Facility::query()
            ->with('building')
            ->when($activeOnly, function (Builder $query): void {
                $query->where('is_active', true);
            })
            ->orderBy('name')
            ->get();
    }

    private function backWithError(Exception $exception): RedirectResponse
    {
        return back()
            ->withInput()
            ->withErrors(['error' => $exception->getMessage()]);
    }
}
