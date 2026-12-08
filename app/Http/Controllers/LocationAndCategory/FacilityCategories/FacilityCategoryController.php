<?php

namespace App\Http\Controllers\LocationAndCategory\FacilityCategories;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationAndCategory\FacilityCategories\StoreFacilityCategoryRequest;
use App\Http\Requests\LocationAndCategory\FacilityCategories\UpdateFacilityCategoryRequest;
use App\Models\FacilityCategory;
use App\Services\LocationAndCategory\FacilityCategories\FacilityCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityCategoryController extends Controller
{
    public function __construct(
        protected FacilityCategoryService $facilityCategoryService
    ) {}

    /**
     * Display a listing of facility categories.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', FacilityCategory::class);

        $categories = $this->facilityCategoryService->getPaginatedList($request->all(), 10);

        return view('pages.dashboard.location-and-category.facility-categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new facility category.
     */
    public function create(): View
    {
        $this->authorize('create', FacilityCategory::class);

        $defaultCategories = $this->defaultCategoryPresets();

        return view('pages.dashboard.location-and-category.facility-categories.create', compact('defaultCategories'));
    }

    /**
     * Store a newly created facility category in storage.
     */
    public function store(StoreFacilityCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', FacilityCategory::class);

        $dto = $request->toDto();
        $this->facilityCategoryService->store($dto);

        return redirect()
            ->route('location-and-category.facility-categories.index')
            ->with('success', 'Kategori fasilitas berhasil ditambahkan.');
    }

    /**
     * Display the specified facility category.
     */
    public function show(FacilityCategory $facilityCategory): View
    {
        $this->authorize('view', $facilityCategory);

        $category = $this->facilityCategoryService->findById($facilityCategory->id) ?? $facilityCategory;

        return view('pages.dashboard.location-and-category.facility-categories.show', compact('category'));
    }

    /**
     * Show the form for editing the specified facility category.
     */
    public function edit(FacilityCategory $facilityCategory): View
    {
        $this->authorize('update', $facilityCategory);

        $category = $facilityCategory;
        $defaultCategories = $this->defaultCategoryPresets();

        return view('pages.dashboard.location-and-category.facility-categories.edit', compact('category', 'defaultCategories'));
    }

    /**
     * Update the specified facility category in storage.
     */
    public function update(UpdateFacilityCategoryRequest $request, FacilityCategory $facilityCategory): RedirectResponse
    {
        $this->authorize('update', $facilityCategory);

        $dto = $request->toDto();
        $this->facilityCategoryService->update($facilityCategory, $dto);

        return redirect()
            ->route('location-and-category.facility-categories.index')
            ->with('success', 'Kategori fasilitas berhasil diperbarui.');
    }

    /**
     * Remove or safely deactivate the specified facility category (FR-LCT-06).
     */
    public function destroy(FacilityCategory $facilityCategory): RedirectResponse
    {
        $this->authorize('delete', $facilityCategory);

        $hasDependencies = $this->facilityCategoryService->hasDependencies($facilityCategory);
        $this->facilityCategoryService->delete($facilityCategory);

        $message = $hasDependencies
            ? 'Kategori fasilitas dinonaktifkan via Soft Delete karena terhubung dengan data fasilitas.'
            : 'Kategori fasilitas berhasil dihapus.';

        return redirect()
            ->route('location-and-category.facility-categories.index')
            ->with('success', $message);
    }

    /**
     * Toggle the active status of the specified facility category.
     */
    public function toggleStatus(FacilityCategory $facilityCategory): RedirectResponse
    {
        $this->authorize('toggleStatus', $facilityCategory);

        $this->facilityCategoryService->toggleStatus($facilityCategory);

        return back()->with('success', 'Status kategori fasilitas berhasil diubah.');
    }

    /**
     * Predefined default facility category presets for quick-fill.
     *
     * @return array<string, string>
     */
    private function defaultCategoryPresets(): array
    {
        return [
            'Instalasi Listrik' => 'Kategori fasilitas kelistrikan, panel daya, pencahayaan, dan perkabelan.',
            'AC & Ventilasi' => 'Heating, Ventilation, and Air Conditioning (pendingin ruangan, exhaust, dan sirkulasi udara).',
            'Plumbing & Sanitasi' => 'Instalasi perpipaan, sanitasi, suplai air bersih, drainase, dan kran.',
            'Struktur Bangunan' => 'Struktur bangunan fisik seperti dinding, lantai, atap, plafon, pintu, dan jendela.',
        ];
    }
}
