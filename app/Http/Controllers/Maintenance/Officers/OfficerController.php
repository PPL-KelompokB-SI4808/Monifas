<?php

namespace App\Http\Controllers\Maintenance\Officers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\Officers\FilterOfficerRequest;
use App\Http\Requests\Maintenance\Officers\StoreOfficerRequest;
use App\Http\Requests\Maintenance\Officers\UpdateOfficerRequest;
use App\Models\MaintenanceOfficer;
use App\Models\User;
use App\Services\Maintenance\Officers\OfficerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class OfficerController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            'auth',
            new Middleware('role:admin,management,supervisor'),
        ];
    }

    public function __construct(
        protected OfficerService $officerService,
    ) {}

    /**
     * Display a listing of maintenance officers.
     */
    public function index(FilterOfficerRequest $request): View
    {
        $this->authorize('viewAny', MaintenanceOfficer::class);

        $filters = $request->validated();
        $officers = $this->officerService->paginateOfficers(filters: $filters);
        $skills = $this->officerService->getAvailableSkills();
        $zones = $this->officerService->getAvailableZones();

        return view('pages.dashboard.maintenance.officers.index', compact('officers', 'skills', 'zones', 'filters'));
    }

    /**
     * Show the form for creating a maintenance officer.
     */
    public function create(): View
    {
        $this->authorize('create', MaintenanceOfficer::class);

        $users = User::query()
            ->whereDoesntHave('maintenanceOfficer')
            ->orderBy('name')
            ->get();

        $skills = $this->officerService->getAvailableSkills();
        $zones = $this->officerService->getAvailableZones();

        return view('pages.dashboard.maintenance.officers.create', compact('users', 'skills', 'zones'));
    }

    /**
     * Store a newly created maintenance officer.
     */
    public function store(StoreOfficerRequest $request): RedirectResponse
    {
        $this->authorize('create', MaintenanceOfficer::class);

        $this->officerService->createOfficer($request->validated());

        return redirect()
            ->route('maintenance.officers.index')
            ->with('status', 'Petugas pemeliharaan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing a maintenance officer.
     */
    public function edit(MaintenanceOfficer $officer): View
    {
        $this->authorize('update', $officer);

        $users = User::query()
            ->where(function ($query) use ($officer): void {
                $query->whereDoesntHave('maintenanceOfficer')
                    ->orWhere('id', $officer->user_id);
            })
            ->orderBy('name')
            ->get();

        $officer = $this->officerService->getOfficerDetails($officer);
        $skills = $this->officerService->getAvailableSkills();
        $zones = $this->officerService->getAvailableZones();

        return view('pages.dashboard.maintenance.officers.edit', compact('officer', 'users', 'skills', 'zones'));
    }

    /**
     * Display an officer's profile and assignment history.
     */
    public function show(MaintenanceOfficer $officer): View
    {
        $this->authorize('view', $officer);

        $officer = $this->officerService->getOfficerDetails($officer);
        $history = $this->officerService->getHistory($officer);

        return view('pages.dashboard.maintenance.officers.show', compact('officer', 'history'));
    }

    /**
     * Update the specified maintenance officer.
     */
    public function update(UpdateOfficerRequest $request, MaintenanceOfficer $officer): RedirectResponse
    {
        $this->authorize('update', $officer);

        $this->officerService->updateOfficer($officer, $request->validated());

        return redirect()
            ->route('maintenance.officers.index')
            ->with('status', 'Data petugas pemeliharaan berhasil diperbarui.');
    }

    /**
     * Remove the specified maintenance officer.
     */
    public function destroy(MaintenanceOfficer $officer): RedirectResponse
    {
        $this->authorize('delete', $officer);

        if (! $this->officerService->deleteOfficer($officer)) {
            return redirect()
                ->route('maintenance.officers.index')
                ->withErrors(['error' => 'Petugas pemeliharaan gagal dihapus.']);
        }

        return redirect()
            ->route('maintenance.officers.index')
            ->with('status', 'Petugas pemeliharaan berhasil dihapus.');
    }

    /**
     * Toggle the specified maintenance officer's availability.
     */
    public function toggleAvailability(MaintenanceOfficer $officer): RedirectResponse
    {
        $this->authorize('toggleAvailability', $officer);

        if (! $this->officerService->toggleAvailability($officer)) {
            return back()->withErrors(['error' => 'Status ketersediaan petugas gagal diubah.']);
        }

        return back()->with('status', 'Status ketersediaan petugas berhasil diubah.');
    }
}
