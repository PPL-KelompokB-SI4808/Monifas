<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Repair;
use App\Models\User;

class RepairPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::RepairRepairsView);
    }

    public function view(User $user, Repair $repair): bool
    {
        if (! $user->hasPermission(Permission::RepairRepairsView)) {
            return false;
        }

        if ($user->hasPermission(Permission::RepairRepairsViewAll)) {
            return true;
        }

        if ($user->hasRole(UserRole::Technician)) {
            $officerId = $user->maintenanceOfficer?->id;

            return $officerId !== null && (int) $repair->officer_id === (int) $officerId;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::RepairRepairsManage);
    }

    public function update(User $user, Repair $repair): bool
    {
        if (! $user->hasPermission(Permission::RepairRepairsManage)) {
            return false;
        }

        if ($user->hasPermission(Permission::RepairRepairsViewAll)) {
            return true;
        }

        if ($user->hasRole(UserRole::Technician)) {
            $officerId = $user->maintenanceOfficer?->id;

            return $officerId !== null && (int) $repair->officer_id === (int) $officerId;
        }

        return false;
    }

    public function delete(User $user, Repair $repair): bool
    {
        if ($user->hasPermission(Permission::RepairRepairsDelete)) {
            return true;
        }

        if ($user->hasRole(UserRole::Technician) && $user->hasPermission(Permission::RepairRepairsManage)) {
            $officerId = $user->maintenanceOfficer?->id;

            return $officerId !== null && (int) $repair->officer_id === (int) $officerId;
        }

        return false;
    }
}
