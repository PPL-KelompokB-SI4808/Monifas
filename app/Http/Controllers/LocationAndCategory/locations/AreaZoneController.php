<?php

namespace App\Http\Controllers\LocationAndCategory\Locations;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\LocationAndCategory\Locations\StoreAreaZoneRequest;
use App\Http\Requests\LocationAndCategory\Locations\UpdateAreaZoneRequest;
use App\Models\AreaZone;
use App\Services\LocationAndCategory\Locations\AreaZoneService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AreaZoneController extends Controller
{
    public function __construct(
        protected AreaZoneService $areaZoneService
    ) {}

    /**
     * Display a listing of area zones and operational coverage.
     */
    public function index(Request $request): View
    {
        Gate::authorize(Permission::LocationLocationsView->value);

        $areaZones = $this->areaZoneService->getPaginatedList($request->all(), 10);
        $locations = $this->areaZoneService->getActiveLocations();
        $stats = $this->areaZoneService->getSummaryStats();

        return view('pages.dashboard.location-and-category.area-zones.index', compact('areaZones', 'locations', 'stats'));
    }

    /**
     * Show the form for creating a new area zone.
     */
    public function create(): View
    {
        Gate::authorize(Permission::LocationLocationsManage->value);

        $locations = $this->areaZoneService->getActiveLocations();

        return view('pages.dashboard.location-and-category.area-zones.create', compact('locations'));
    }

    /**
     * Store a newly created area zone in storage.
     */
    public function store(StoreAreaZoneRequest $request): RedirectResponse
    {
        Gate::authorize(Permission::LocationLocationsManage->value);

        $this->areaZoneService->store($request->validated());

        return redirect()
            ->route('location-and-category.area-zones.index')
            ->with('success', 'Zona sub-kawasan berhasil ditambahkan.');
    }

    /**
     * Display the specified area zone.
     */
    public function show(AreaZone $areaZone): View
    {
        Gate::authorize(Permission::LocationLocationsView->value);

        $areaZone = $this->areaZoneService->findById($areaZone->id) ?? $areaZone;

        return view('pages.dashboard.location-and-category.area-zones.show', compact('areaZone'));
    }

    /**
     * Show the form for editing the specified area zone.
     */
    public function edit(AreaZone $areaZone): View
    {
        Gate::authorize(Permission::LocationLocationsManage->value);

        $locations = $this->areaZoneService->getActiveLocations();

        return view('pages.dashboard.location-and-category.area-zones.edit', compact('areaZone', 'locations'));
    }

    /**
     * Update the specified area zone in storage.
     */
    public function update(UpdateAreaZoneRequest $request, AreaZone $areaZone): RedirectResponse
    {
        Gate::authorize(Permission::LocationLocationsManage->value);

        $this->areaZoneService->update($areaZone, $request->validated());

        return redirect()
            ->route('location-and-category.area-zones.index')
            ->with('success', 'Zona sub-kawasan berhasil diperbarui.');
    }

    /**
     * Remove or safely deactivate the specified area zone.
     */
    public function destroy(AreaZone $areaZone): RedirectResponse
    {
        Gate::authorize(Permission::LocationLocationsManage->value);

        $hasBuildings = $areaZone->buildings()->exists();
        $this->areaZoneService->delete($areaZone);

        $message = $hasBuildings
            ? 'Zona dinonaktifkan karena masih memiliki gedung terkait.'
            : 'Zona sub-kawasan berhasil dihapus.';

        return redirect()
            ->route('location-and-category.area-zones.index')
            ->with('success', $message);
    }

    /**
     * Toggle active status of an area zone.
     */
    public function toggleStatus(AreaZone $areaZone): RedirectResponse
    {
        Gate::authorize(Permission::LocationLocationsManage->value);

        $this->areaZoneService->toggleStatus($areaZone);

        return back()->with('success', 'Status keaktifan zona berhasil diubah.');
    }
}
