<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Repair;
use App\Models\RepairMaterial;
use App\Models\User;

class RepairMaterialPolicy
{
    public function viewAny(User $user, ?Repair $repair = null): bool
    {
        if (! $user->hasPermission(Permission::RepairMaterialsView)) {
            return false;
        }

        if ($repair === null || $user->hasPermission(Permission::RepairRepairsViewAll)) {
            return true;
        }

        return $this->ownsRepair($user, $repair);
    }

    public function create(User $user, ?Repair $repair = null): bool
    {
        if (! $user->hasPermission(Permission::RepairMaterialsManage)) {
            return false;
        }

        if ($repair === null || $user->hasPermission(Permission::RepairRepairsViewAll)) {
            return true;
        }

        return $this->ownsRepair($user, $repair);
    }

    public function update(User $user, RepairMaterial $material): bool
    {
        if (! $user->hasPermission(Permission::RepairMaterialsManage)) {
            return false;
        }

        if ($user->hasPermission(Permission::RepairRepairsViewAll)) {
            return true;
        }

        $repair = $material->repair;

        return $repair instanceof Repair && $this->ownsRepair($user, $repair);
    }

    public function delete(User $user, RepairMaterial $material): bool
    {
        return $this->update($user, $material);
    }

    protected function ownsRepair(User $user, Repair $repair): bool
    {
        if (! $user->hasRole(UserRole::Technician)) {
            return false;
        }

        $officerId = $user->maintenanceOfficer?->id;

        return $officerId !== null && (int) $repair->officer_id === (int) $officerId;
    }
}
