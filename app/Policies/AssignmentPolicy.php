<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::MaintenanceAssignmentsView);
    }

    public function view(User $user, Assignment $assignment): bool
    {
        if (! $user->hasPermission(Permission::MaintenanceAssignmentsView)) {
            return false;
        }

        if ($user->hasPermission(Permission::MaintenanceAssignmentsViewAll)) {
            return true;
        }

        if ($user->hasRole(UserRole::Technician)) {
            $officerId = $user->maintenanceOfficer?->id;

            return $officerId !== null && (int) $assignment->officer_id === (int) $officerId;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::MaintenanceAssignmentsManage);
    }

    public function reassign(User $user, Assignment $assignment): bool
    {
        return $user->hasPermission(Permission::MaintenanceAssignmentsManage);
    }

    public function cancel(User $user, Assignment $assignment): bool
    {
        return $user->hasPermission(Permission::MaintenanceAssignmentsManage);
    }
}
