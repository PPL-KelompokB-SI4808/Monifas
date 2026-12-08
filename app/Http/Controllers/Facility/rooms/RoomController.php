<?php

namespace App\Http\Controllers\Facility\Rooms;

use App\DTOs\Facility\RoomData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\Rooms\StoreRoomRequest;
use App\Http\Requests\Facility\Rooms\UpdateRoomRequest;
use App\Models\Building;
use App\Models\Location;
use App\Models\Room;
use App\Services\Facility\Rooms\RoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(protected RoomService $roomService) {}

    public function index(): View
    {
        $this->authorize('viewAny', Room::class);

        $rooms = $this->roomService->getPaginatedList(request()->all());
        $locations = Location::orderBy('name')->get();
        $buildings = Building::where('is_active', true)->orderBy('name')->get();

        return view('pages.dashboard.facility.rooms.index', compact('rooms', 'locations', 'buildings'));
    }

    public function create(): View
    {
        $this->authorize('create', Room::class);

        $buildings = Building::where('is_active', true)->orderBy('name')->get();

        return view('pages.dashboard.facility.rooms.create', compact('buildings'));
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $dto = RoomData::fromRequest($request);
        $this->roomService->store($dto);

        return redirect()->route('facility.rooms.index')
            ->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function show(Room $room): View
    {
        $this->authorize('view', $room);

        $room->load(['building.location', 'building.areaZone', 'facilities']);

        return view('pages.dashboard.facility.rooms.show', compact('room'));
    }

    public function edit(Room $room): View
    {
        $this->authorize('update', $room);

        $buildings = Building::where('is_active', true)->orderBy('name')->get();

        return view('pages.dashboard.facility.rooms.edit', compact('room', 'buildings'));
    }

    public function update(UpdateRoomRequest $request, Room $room): RedirectResponse
    {
        $dto = RoomData::fromRequest($request);
        $this->roomService->update($room, $dto);

        return redirect()->route('facility.rooms.index')
            ->with('success', 'Ruangan berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $this->authorize('delete', $room);

        $this->roomService->delete($room);

        return redirect()->route('facility.rooms.index')
            ->with('success', 'Ruangan berhasil dihapus atau dinonaktifkan.');
    }
}
