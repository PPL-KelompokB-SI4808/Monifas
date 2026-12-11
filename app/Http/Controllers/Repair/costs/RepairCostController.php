<?php

namespace App\Http\Controllers\Repair\costs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Repair\costs\StoreRepairCostRequest;
use App\Http\Requests\Repair\costs\UpdateRepairCostRequest;
use App\Models\Repair;
use App\Models\RepairCost;
use App\Services\Repair\costs\RepairCostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RepairCostController extends Controller
{
    public function __construct(
        protected RepairCostService $repairCostService
    ) {}

    /**
     * Menampilkan rekapitulasi biaya perbaikan.
     */
    public function index(): View
    {
        $costs = $this->repairCostService->getRecap();
        $buildingRecap = $this->repairCostService->getRecapByBuilding();
        $componentRecap = $this->repairCostService->getRecapByComponent();
        $grandTotal = $this->repairCostService->calculateGrandTotal();

        $totalRepairs = $costs->count();

        return view('pages.dashboard.repair.costs.index', compact(
            'costs',
            'buildingRecap',
            'componentRecap',
            'grandTotal',
            'totalRepairs'
        ));
    }

    /**
     * Menampilkan form pencatatan biaya.
     */
    public function create(Repair $repair): View
    {
        return view(
            'pages.dashboard.repair.costs.create',
            compact('repair')
        );
    }

    /**
     * Menyimpan biaya perbaikan.
     */
    public function store(StoreRepairCostRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['recorded_by'] = auth()->id();

        $this->repairCostService->store($data);

        return redirect()
            ->route('repair.costs.index')
            ->with('success', 'Biaya perbaikan berhasil dicatat.');
    }

    /**
     * Menampilkan form edit biaya.
     */
    public function edit(RepairCost $repairCost): View
    {
        return view(
        'pages.dashboard.repair.costs.partials.edit',
        compact('repairCost')
        );
    }

    /**
     * Menampilkan detail biaya perbaikan.
     */
    public function show(RepairCost $repairCost): View
    {
        return view(
            'pages.dashboard.repair.costs.show',
            compact('repairCost')
        );
    }

    /**
     * Memperbarui biaya perbaikan.
     */
    public function update(
        UpdateRepairCostRequest $request,
        RepairCost $repairCost
    ): RedirectResponse {
        $this->repairCostService->update(
            $repairCost,
            $request->validated()
        );

        return redirect()
            ->route('repair.costs.index')
            ->with('success', 'Biaya perbaikan berhasil diperbarui.');
    }

    /**
     * Menghapus data biaya perbaikan.
     */
    public function destroy(RepairCost $repairCost): RedirectResponse
    {
        $this->repairCostService->delete($repairCost);

        return redirect()
            ->route('repair.costs.index')
            ->with('success', 'Biaya perbaikan berhasil dihapus.');
    }
}
