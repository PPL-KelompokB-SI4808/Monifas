<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::SupportingAnnouncementsView;
    }

    protected function managePermission(): Permission
    {
        return Permission::SupportingAnnouncementsManage;
    }

    public function archive(User $user, Announcement $announcement): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
