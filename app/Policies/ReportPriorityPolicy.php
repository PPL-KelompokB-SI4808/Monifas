<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ReportPriority;
use App\Models\User;

class ReportPriorityPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::ReportingPrioritiesView;
    }

    protected function managePermission(): Permission
    {
        return Permission::ReportingPrioritiesManage;
    }

    public function toggleStatus(User $user, ReportPriority $reportPriority): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function syncOrder(User $user): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
