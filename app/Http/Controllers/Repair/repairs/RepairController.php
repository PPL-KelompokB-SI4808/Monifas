<?php

namespace App\Http\Controllers\Repair\repairs;

use App\Enums\FacilityCondition;
use App\Enums\Permission;
use App\Enums\RepairExecutionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Repair\Repairs\StoreRepairRequest;
use App\Http\Requests\Repair\Repairs\UpdateRepairRequest;
use App\Models\Assignment;
use App\Models\Facility;
use App\Models\MaintenanceOfficer;
use App\Models\Repair;
use App\Models\Report;
use App\Models\User;
use App\Services\Repair\repairs\RepairService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RepairController extends Controller
{
    public function __construct(
        private readonly RepairService $repairService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Repair::class);

        $filters = $request->only([
            'facility_id',
            'officer_id',
            'location_id',
            'started_from',
            'started_until',
        ]);

        $user = $request->user();

        if ($user instanceof User && $user->hasRole(UserRole::Technician) && ! $user->hasPermission(Permission::RepairRepairsViewAll)) {
            $filters['officer_id'] = $user->maintenanceOfficer->id ?? -1;
        }

        $repairs = $this->repairService->history($filters);

        return view(
            'pages.dashboard.repair.repairs.index',
            compact('repairs')
        );
    }

    public function create(): View
    {
        $this->authorize('create', Repair::class);

        return view('pages.dashboard.repair.repairs.create', $this->formOptions());
    }

    public function store(StoreRepairRequest $request): RedirectResponse
    {
        $this->authorize('create', Repair::class);

        $repair = $this->repairService->create($request->validated());

        return redirect()
            ->route('repair.repairs.show', $repair)
            ->with('success', 'Data perbaikan berhasil ditambahkan.');
    }

    public function show(Repair $repair): View
    {
        $this->authorize('view', $repair);

        $repair->load([
            'assignment',
            'report',
            'facility',
            'officer',
            'materials',
            'feedback',
        ]);

        return view(
            'pages.dashboard.repair.repairs.show',
            compact('repair')
        );
    }

    public function edit(Repair $repair): View
    {
        $this->authorize('update', $repair);

        return view(
            'pages.dashboard.repair.repairs.edit',
            array_merge(compact('repair'), $this->formOptions($repair))
        );
    }

    public function update(
        UpdateRepairRequest $request,
        Repair $repair
    ): RedirectResponse {
        $this->authorize('update', $repair);

        $this->repairService->update(
            $repair,
            $request->validated()
        );

        return redirect()
            ->route('repair.repairs.show', $repair)
            ->with('success', 'Data perbaikan berhasil diperbarui.');
    }

    public function destroy(Repair $repair): RedirectResponse
    {
        $this->authorize('delete', $repair);

        $repair->delete();

        return redirect()
            ->route('repair.repairs.index')
            ->with('success', 'Data perbaikan berhasil dihapus.');
    }

    /**
     * Lookup options for the repair create/edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(?Repair $repair = null): array
    {
        $assignments = Assignment::query()
            ->with(['report', 'officer.user'])
            ->where(function ($query) use ($repair): void {
                $query->whereDoesntHave('repair');

                if ($repair) {
                    $query->orWhere('id', $repair->assignment_id);
                }
            })
            ->latest('id')
            ->get();

        $reports = Report::query()
            ->latest('id')
            ->get(['id', 'ticket_number', 'title']);

        $facilities = Facility::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $officers = MaintenanceOfficer::query()
            ->with('user')
            ->where('is_active', true)
            ->orderBy('employee_code')
            ->get();

        return [
            'assignments' => $assignments,
            'reports' => $reports,
            'facilities' => $facilities,
            'officers' => $officers,
            'conditions' => FacilityCondition::cases(),
            'statuses' => RepairExecutionStatus::cases(),
        ];
    }
}
