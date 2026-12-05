<?php

namespace App\Policies;

use App\Enums\Permission;

class BuildingPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::FacilityBuildingsView;
    }

    protected function managePermission(): Permission
    {
        return Permission::FacilityBuildingsManage;
    }
}
