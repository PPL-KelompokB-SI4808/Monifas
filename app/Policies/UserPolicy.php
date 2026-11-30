<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class UserPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::UsersAndAccessUsersManage;
    }

    protected function managePermission(): Permission
    {
        return Permission::UsersAndAccessUsersManage;
    }

    public function toggleActive(User $user, User $target): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
