<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ReportingReportsView);
    }

    public function view(User $user, Report $report): bool
    {
        if (! $user->hasPermission(Permission::ReportingReportsView)) {
            return false;
        }

        if ($user->hasPermission(Permission::ReportingReportsViewAll)) {
            return true;
        }

        if ($user->hasRole(UserRole::Technician)) {
            $officerId = $user->maintenanceOfficer?->id;

            if ($officerId === null) {
                return false;
            }

            return $report->assignments()->where('officer_id', $officerId)->exists()
                || $report->repairs()->where('officer_id', $officerId)->exists();
        }

        return (int) $report->reporter_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ReportingReportsCreate);
    }

    public function update(User $user, Report $report): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermission(Permission::ReportingReportsManageAll)) {
            return true;
        }

        return (int) $report->reporter_id === (int) $user->id;
    }

    public function delete(User $user, Report $report): bool
    {
        return $this->update($user, $report);
    }

    public function verify(User $user, Report $report): bool
    {
        return $user->hasPermission(Permission::ReportingReportsVerify);
    }
}
