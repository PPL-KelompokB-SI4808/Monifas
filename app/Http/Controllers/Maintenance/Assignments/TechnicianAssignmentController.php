<?php

namespace App\Http\Controllers\Maintenance\Assignments;

use App\Enums\AssignmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\Assignments\RespondAssignmentRequest;
use App\Http\Requests\Maintenance\Assignments\UpdateAssignmentProgressRequest;
use App\Models\Assignment;
use App\Models\User;
use App\Services\Maintenance\Assignments\AssignmentService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TechnicianAssignmentController extends Controller
{
    public function __construct(protected AssignmentService $assignmentService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $status = $request->query('status');
        $tasks = $this->assignmentService->paginateOfficerTasks($user, [
            'status' => is_string($status) ? $status : null,
        ]);
        $statuses = AssignmentStatus::cases();

        return view('pages.dashboard.maintenance.assignments.my-tasks', compact('tasks', 'statuses'));
    }

    public function show(Assignment $assignment): View
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $officer = $assignment->officer;
        if ($officer === null || (int) $officer->user_id !== $user->id) {
            abort(403);
        }

        $assignment->load([
            'report.facility',
            'report.building',
            'report.location',
            'report.priority',
            'report.evidences',
            'officer',
            'repair',
            'maintenanceSchedule.facility',
        ]);

        return view('pages.dashboard.maintenance.assignments.show-task', compact('assignment'));
    }

    public function respond(RespondAssignmentRequest $request, Assignment $assignment): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $officer = $assignment->officer;
        if ($officer === null || (int) $officer->user_id !== $user->id) {
            abort(403);
        }

        $action = (string) $request->validated('action');

        try {
            if ($action === 'accept') {
                $this->assignmentService->acceptAssignment($assignment, $user);
                $message = 'Tugas berhasil diterima.';
            } else {
                $this->assignmentService->rejectAssignment(
                    $assignment,
                    (string) $request->validated('reason'),
                    $user,
                );
                $message = 'Tugas berhasil ditolak.';
            }
        } catch (Exception $exception) {
            return back()
                ->withInput()
                ->withErrors(['error' => $exception->getMessage()]);
        }

        return redirect()
            ->route('maintenance.assignments.my-tasks.show', $assignment)
            ->with('status', $message);
    }

    public function updateProgress(
        UpdateAssignmentProgressRequest $request,
        Assignment $assignment
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $officer = $assignment->officer;
        if ($officer === null || (int) $officer->user_id !== $user->id) {
            abort(403);
        }

        $status = AssignmentStatus::from((string) $request->validated('status'));

        try {
            $this->assignmentService->updateProgress($assignment, $status, $user);
        } catch (Exception $exception) {
            return back()
                ->withInput()
                ->withErrors(['error' => $exception->getMessage()]);
        }

        $message = $status === AssignmentStatus::InProgress
            ? 'Tugas berhasil dimulai.'
            : 'Tugas berhasil diselesaikan.';

        return redirect()
            ->route('maintenance.assignments.my-tasks.show', $assignment)
            ->with('status', $message);
    }
}
