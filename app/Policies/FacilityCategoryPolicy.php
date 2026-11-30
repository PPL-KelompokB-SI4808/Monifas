<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\FacilityCategory;
use App\Models\User;

class FacilityCategoryPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::LocationFacilityCategoriesView;
    }

    protected function managePermission(): Permission
    {
        return Permission::LocationFacilityCategoriesManage;
    }

    public function toggleStatus(User $user, FacilityCategory $facilityCategory): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
