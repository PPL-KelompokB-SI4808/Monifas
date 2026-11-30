<?php

namespace App\Policies;

use App\Enums\Permission;

class FacilityPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::FacilityFacilitiesView;
    }

    protected function managePermission(): Permission
    {
        return Permission::FacilityFacilitiesManage;
    }
}
