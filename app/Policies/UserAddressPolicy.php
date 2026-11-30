<?php

namespace App\Policies;

use App\Enums\Permission;

class UserAddressPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::UsersAndAccessAddressesManage;
    }

    protected function managePermission(): Permission
    {
        return Permission::UsersAndAccessAddressesManage;
    }
}
