<?php

namespace App\Http\Controllers\Facility\Facilities;

use App\DTOs\Facility\FacilityData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\Facilities\StoreFacilityRequest;
use App\Http\Requests\Facility\Facilities\UpdateFacilityRequest;
use App\Models\Facility;
use App\Services\Facility\Facilities\FacilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function __construct(private readonly FacilityService $facilityService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Facility::class);

        $facilities = $this->facilityService->getPaginatedList($request->only([
            'search', 'location_id', 'building_id', 'facility_category_id', 'condition', 'is_active',
        ]));

        return view('pages.dashboard.facility.facilities.index', [
            'facilities' => $facilities,
            ...$this->facilityService->getFormOptions(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Facility::class);

        return view('pages.dashboard.facility.facilities.create', $this->facilityService->getFormOptions());
    }

    public function store(StoreFacilityRequest $request): RedirectResponse
    {
        $this->authorize('create', Facility::class);

        $this->facilityService->store(FacilityData::fromArray($request->validated()));

        return redirect()->route('facility.facilities.index')
            ->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function show(Facility $facility): View
    {
        $this->authorize('view', $facility);

        return view('pages.dashboard.facility.facilities.show', [
            'facility' => $this->facilityService->loadDetail($facility),
        ]);
    }

    public function edit(Facility $facility): View
    {
        $this->authorize('update', $facility);

        return view('pages.dashboard.facility.facilities.edit', [
            'facility' => $facility,
            ...$this->facilityService->getFormOptions(),
        ]);
    }

    public function update(UpdateFacilityRequest $request, Facility $facility): RedirectResponse
    {
        $this->authorize('update', $facility);

        $this->facilityService->update($facility, FacilityData::fromArray($request->validated()));

        return redirect()->route('facility.facilities.index')
            ->with('success', 'Fasilitas berhasil diperbarui.');
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        $this->authorize('delete', $facility);

        $this->facilityService->delete($facility);

        return redirect()->route('facility.facilities.index')
            ->with('success', 'Fasilitas berhasil dihapus.');
    }
}
