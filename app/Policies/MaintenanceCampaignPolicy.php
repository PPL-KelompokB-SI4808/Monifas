<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\MaintenanceCampaign;
use App\Models\User;

class MaintenanceCampaignPolicy extends BasePermissionPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::SupportingCampaignsView;
    }

    protected function managePermission(): Permission
    {
        return Permission::SupportingCampaignsManage;
    }

    public function cancel(User $user, MaintenanceCampaign $campaign): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
