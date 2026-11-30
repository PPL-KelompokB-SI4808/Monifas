<?php

namespace App\Policies;

use App\Enums\Permission;

class RolePolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::UsersAndAccessRolesManage;
    }

    protected function managePermission(): Permission
    {
        return Permission::UsersAndAccessRolesManage;
    }
}
