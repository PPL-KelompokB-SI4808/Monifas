<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\MaintenanceOfficer;
use App\Models\User;

class MaintenanceOfficerPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::MaintenanceOfficersView;
    }

    protected function managePermission(): Permission
    {
        return Permission::MaintenanceOfficersManage;
    }

    public function toggleAvailability(User $user, MaintenanceOfficer $officer): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
