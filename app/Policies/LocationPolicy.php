<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Location;
use App\Models\User;

class LocationPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::LocationLocationsView;
    }

    protected function managePermission(): Permission
    {
        return Permission::LocationLocationsManage;
    }

    public function toggleStatus(User $user, Location $location): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
