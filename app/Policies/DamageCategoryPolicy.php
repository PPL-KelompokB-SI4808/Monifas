<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\DamageCategory;
use App\Models\User;

class DamageCategoryPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::LocationDamageCategoriesView;
    }

    protected function managePermission(): Permission
    {
        return Permission::LocationDamageCategoriesManage;
    }

    public function toggleStatus(User $user, DamageCategory $damageCategory): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
