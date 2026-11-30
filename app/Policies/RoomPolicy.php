<?php

namespace App\Policies;

use App\Enums\Permission;

class RoomPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::FacilityRoomsView;
    }

    protected function managePermission(): Permission
    {
        return Permission::FacilityRoomsManage;
    }
}
