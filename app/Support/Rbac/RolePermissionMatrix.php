<?php

namespace App\Support\Rbac;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;

class RolePermissionMatrix
{
    /**
     * Get all permissions granted to a given role.
     *
     * @return list<Permission>
     */
    public static function permissionsFor(UserRole $role): array
    {
        return match ($role) {
            UserRole::Admin => Permission::cases(),

            UserRole::Management => [
                Permission::MonitoringDashboardView,
                Permission::MonitoringMaintenanceReportView,
                Permission::MonitoringMaintenanceReportExport,
                Permission::MonitoringSlaView,

                Permission::FacilityBuildingsView,
                Permission::FacilityBuildingsManage,
                Permission::FacilityRoomsView,
                Permission::FacilityRoomsManage,
                Permission::FacilityFacilitiesView,
                Permission::FacilityFacilitiesManage,

                Permission::LocationLocationsView,
                Permission::LocationFacilityCategoriesView,
                Permission::LocationDamageCategoriesView,

                Permission::ReportingReportsView,
                Permission::ReportingReportsViewAll,
                Permission::ReportingReportsCreate,
                Permission::ReportingReportsManageAll,
                Permission::ReportingReportsVerify,
                Permission::ReportingReportEvidenceView,
                Permission::ReportingPrioritiesView,
                Permission::ReportingPrioritiesManage,

                Permission::MaintenanceOfficersView,
                Permission::MaintenanceOfficersManage,
                Permission::MaintenanceAssignmentsView,
                Permission::MaintenanceAssignmentsViewAll,
                Permission::MaintenanceAssignmentsManage,
                Permission::MaintenanceSchedulesView,

                Permission::RepairRepairsView,
                Permission::RepairRepairsViewAll,
                Permission::RepairRepairsManage,
                Permission::RepairRepairsDelete,
                Permission::RepairMaterialsView,
                Permission::RepairMaterialsManage,
                Permission::RepairCostsView,

                Permission::SupportingAnnouncementsView,
                Permission::SupportingAnnouncementsManage,
                Permission::SupportingFeedbackView,
                Permission::SupportingFeedbackRespond,
                Permission::SupportingFeedbackDeleteAny,
                Permission::SupportingCampaignsView,
                Permission::SupportingCampaignsManage,
            ],

            UserRole::Supervisor => [
                Permission::MonitoringDashboardView,
                Permission::MonitoringMaintenanceReportView,
                Permission::MonitoringMaintenanceReportExport,
                Permission::MonitoringSlaView,

                Permission::FacilityBuildingsView,
                Permission::FacilityBuildingsManage,
                Permission::FacilityRoomsView,
                Permission::FacilityRoomsManage,
                Permission::FacilityFacilitiesView,
                Permission::FacilityFacilitiesManage,

                Permission::LocationLocationsView,
                Permission::LocationFacilityCategoriesView,
                Permission::LocationDamageCategoriesView,

                Permission::ReportingReportsView,
                Permission::ReportingReportsViewAll,
                Permission::ReportingReportsCreate,
                Permission::ReportingReportsVerify,
                Permission::ReportingReportEvidenceView,
                Permission::ReportingPrioritiesView,
                Permission::ReportingPrioritiesManage,

                Permission::MaintenanceOfficersView,
                Permission::MaintenanceOfficersManage,
                Permission::MaintenanceAssignmentsView,
                Permission::MaintenanceAssignmentsViewAll,
                Permission::MaintenanceAssignmentsManage,
                Permission::MaintenanceSchedulesView,

                Permission::RepairRepairsView,
                Permission::RepairRepairsViewAll,
                Permission::RepairRepairsManage,
                Permission::RepairRepairsDelete,
                Permission::RepairMaterialsView,
                Permission::RepairMaterialsManage,
                Permission::RepairCostsView,

                Permission::SupportingAnnouncementsView,
                Permission::SupportingFeedbackView,
                Permission::SupportingFeedbackRespond,
                Permission::SupportingCampaignsView,
            ],

            UserRole::Technician => [
                Permission::ReportingReportsView,

                Permission::MaintenanceAssignmentsView,
                Permission::MaintenanceSchedulesView,

                Permission::RepairRepairsView,
                Permission::RepairRepairsManage,
                Permission::RepairMaterialsView,
                Permission::RepairMaterialsManage,
                Permission::RepairCostsView,

                Permission::SupportingFeedbackView,
            ],

            UserRole::FacilityUser => [
                Permission::FacilityBuildingsView,

                Permission::ReportingReportsView,
                Permission::ReportingReportsCreate,

                Permission::SupportingFeedbackView,
                Permission::SupportingFeedbackCreate,
            ],
        };
    }

    /**
     * Determine whether a user holds the given permission.
     */
    public static function hasPermission(?User $user, Permission|string $permission): bool
    {
        if (! $user instanceof User || ! $user->is_active) {
            return false;
        }

        $roleSlug = $user->role?->slug;

        if (! is_string($roleSlug) || $roleSlug === '') {
            return false;
        }

        $roleEnum = UserRole::tryFrom($roleSlug);

        if ($roleEnum === null) {
            return false;
        }

        if ($roleEnum === UserRole::Admin) {
            return true;
        }

        $permissionEnum = $permission instanceof Permission
            ? $permission
            : Permission::tryFrom($permission);

        if ($permissionEnum === null) {
            return false;
        }

        return in_array($permissionEnum, self::permissionsFor($roleEnum), true);
    }

    /**
     * Resolve the default dashboard route name for an authenticated user.
     */
    public static function defaultDashboardRouteFor(?User $user): string
    {
        if (! $user instanceof User || ! $user->is_active) {
            return 'home';
        }

        if ($user->hasAnyRole(UserRole::Admin, UserRole::Management, UserRole::Supervisor)) {
            return 'monitoring-and-analytic.dashboard.index';
        }

        if ($user->hasRole(UserRole::Technician)) {
            return 'repair.repairs.index';
        }

        if ($user->hasRole(UserRole::FacilityUser)) {
            return 'reporting.reports.index';
        }

        return 'profile.edit';
    }

    /**
     * Map dashboard fallback module/submodule pairs to their required view permission.
     *
     * @return array<string, Permission>
     */
    public static function submoduleViewPermissions(): array
    {
        return [
            'monitoring-and-analytic.dashboard' => Permission::MonitoringDashboardView,
            'monitoring-and-analytic.maintenance-report' => Permission::MonitoringMaintenanceReportView,
            'monitoring-and-analytic.sla-monitoring' => Permission::MonitoringSlaView,

            'facility.buildings' => Permission::FacilityBuildingsView,
            'facility.rooms' => Permission::FacilityRoomsView,
            'facility.facilities' => Permission::FacilityFacilitiesView,

            'location-and-category.locations' => Permission::LocationLocationsView,
            'location-and-category.facility-categories' => Permission::LocationFacilityCategoriesView,
            'location-and-category.damage-categories' => Permission::LocationDamageCategoriesView,

            'reporting.reports' => Permission::ReportingReportsView,
            'reporting.report-evidence' => Permission::ReportingReportEvidenceView,
            'reporting.report-priorities' => Permission::ReportingPrioritiesView,

            'maintenance.officers' => Permission::MaintenanceOfficersView,
            'maintenance.assignments' => Permission::MaintenanceAssignmentsView,
            'maintenance.schedules' => Permission::MaintenanceSchedulesView,

            'repair.repairs' => Permission::RepairRepairsView,
            'repair.materials' => Permission::RepairMaterialsView,
            'repair.costs' => Permission::RepairCostsView,

            'supporting.announcements' => Permission::SupportingAnnouncementsView,
            'supporting.feedback' => Permission::SupportingFeedbackView,
            'supporting.campaigns' => Permission::SupportingCampaignsView,

            'users-and-access.users' => Permission::UsersAndAccessUsersManage,
            'users-and-access.roles' => Permission::UsersAndAccessRolesManage,
            'users-and-access.user-addresses' => Permission::UsersAndAccessAddressesManage,
        ];
    }

    /**
     * Check whether a user can access a given fallback dashboard module/submodule.
     */
    public static function canAccessSubmodule(?User $user, string $module, string $submodule): bool
    {
        if (! $user instanceof User || ! $user->is_active) {
            return false;
        }

        if ($module === 'users-and-access' && $submodule === 'notifications') {
            return true;
        }

        $key = "{$module}.{$submodule}";
        $permissions = self::submoduleViewPermissions();

        if (! array_key_exists($key, $permissions)) {
            return false;
        }

        return self::hasPermission($user, $permissions[$key]);
    }

    /**
     * Get human-readable permission values for a role (used by RoleService).
     *
     * @return list<string>
     */
    public static function scopeStringsFor(Role|UserRole|string $role): array
    {
        $slug = match (true) {
            $role instanceof Role => $role->slug,
            $role instanceof UserRole => $role->value,
            default => $role,
        };

        $enum = UserRole::tryFrom($slug);

        if ($enum === null) {
            return [];
        }

        if ($enum === UserRole::Admin) {
            return ['*'];
        }

        return array_map(
            static fn (Permission $permission): string => $permission->value,
            self::permissionsFor($enum)
        );
    }
}