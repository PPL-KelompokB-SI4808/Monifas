<?php

namespace App\Http\Controllers\Maintenance\Schedules;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Maintenance\Schedules\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TechnicianScheduleController extends Controller
{
    public function __construct(protected ScheduleService $scheduleService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $schedules = $this->scheduleService->paginateOfficerSchedules($user);

        return view('pages.dashboard.maintenance.schedules.my-schedules', compact('schedules'));
    }
}
