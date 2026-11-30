<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\Rbac\RolePermissionMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admin receives all permissions and monitoring dashboard as default route', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();

    foreach (Permission::cases() as $permission) {
        expect($admin->hasPermission($permission))->toBeTrue();
    }

    expect($admin->defaultDashboardRoute())->toBe('monitoring-and-analytic.dashboard.index');
});

test('management mirrors operational permissions but cannot manage location, categories, users, or roles', function () {
    $management = User::factory()->withRole(UserRole::Management)->create();

    expect($management->hasPermission(Permission::MonitoringDashboardView))->toBeTrue()
        ->and($management->hasPermission(Permission::FacilityBuildingsManage))->toBeTrue()
        ->and($management->hasPermission(Permission::ReportingReportsVerify))->toBeTrue()
        ->and($management->hasPermission(Permission::ReportingPrioritiesManage))->toBeTrue()
        ->and($management->hasPermission(Permission::MaintenanceAssignmentsManage))->toBeTrue()
        ->and($management->hasPermission(Permission::RepairRepairsManage))->toBeTrue()
        ->and($management->hasPermission(Permission::SupportingAnnouncementsManage))->toBeTrue()
        ->and($management->hasPermission(Permission::SupportingCampaignsManage))->toBeTrue()
        ->and($management->hasPermission(Permission::LocationLocationsView))->toBeTrue()
        ->and($management->hasPermission(Permission::LocationFacilityCategoriesView))->toBeTrue()
        ->and($management->hasPermission(Permission::LocationDamageCategoriesView))->toBeTrue()
        ->and($management->hasPermission(Permission::LocationLocationsManage))->toBeFalse()
        ->and($management->hasPermission(Permission::LocationFacilityCategoriesManage))->toBeFalse()
        ->and($management->hasPermission(Permission::LocationDamageCategoriesManage))->toBeFalse()
        ->and($management->hasPermission(Permission::UsersAndAccessUsersManage))->toBeFalse()
        ->and($management->hasPermission(Permission::UsersAndAccessRolesManage))->toBeFalse()
        ->and($management->hasPermission(Permission::UsersAndAccessAddressesManage))->toBeFalse()
        ->and($management->defaultDashboardRoute())->toBe('monitoring-and-analytic.dashboard.index');
});

test('supervisor has read-only access to location, categories, announcements, and campaigns and no user management', function () {
    $supervisor = User::factory()->withRole(UserRole::Supervisor)->create();

    expect($supervisor->hasPermission(Permission::FacilityFacilitiesManage))->toBeTrue()
        ->and($supervisor->hasPermission(Permission::ReportingReportsVerify))->toBeTrue()
        ->and($supervisor->hasPermission(Permission::MaintenanceOfficersManage))->toBeTrue()
        ->and($supervisor->hasPermission(Permission::LocationLocationsView))->toBeTrue()
        ->and($supervisor->hasPermission(Permission::LocationLocationsManage))->toBeFalse()
        ->and($supervisor->hasPermission(Permission::SupportingAnnouncementsView))->toBeTrue()
        ->and($supervisor->hasPermission(Permission::SupportingAnnouncementsManage))->toBeFalse()
        ->and($supervisor->hasPermission(Permission::SupportingCampaignsView))->toBeTrue()
        ->and($supervisor->hasPermission(Permission::SupportingCampaignsManage))->toBeFalse()
        ->and($supervisor->hasPermission(Permission::UsersAndAccessUsersManage))->toBeFalse()
        ->and($supervisor->defaultDashboardRoute())->toBe('monitoring-and-analytic.dashboard.index');
});

test('technician and facility user have strictly scoped permissions and role-specific default routes', function () {
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $facilityUser = User::factory()->withRole(UserRole::FacilityUser)->create();

    expect($technician->hasPermission(Permission::RepairRepairsManage))->toBeTrue()
        ->and($technician->hasPermission(Permission::RepairMaterialsManage))->toBeTrue()
        ->and($technician->hasPermission(Permission::MaintenanceAssignmentsView))->toBeTrue()
        ->and($technician->hasPermission(Permission::MaintenanceAssignmentsManage))->toBeFalse()
        ->and($technician->hasPermission(Permission::ReportingReportsView))->toBeTrue()
        ->and($technician->hasPermission(Permission::ReportingReportsCreate))->toBeFalse()
        ->and($technician->defaultDashboardRoute())->toBe('repair.repairs.index');

    expect($facilityUser->hasPermission(Permission::ReportingReportsView))->toBeTrue()
        ->and($facilityUser->hasPermission(Permission::ReportingReportsCreate))->toBeTrue()
        ->and($facilityUser->hasPermission(Permission::SupportingFeedbackCreate))->toBeTrue()
        ->and($facilityUser->hasPermission(Permission::MonitoringDashboardView))->toBeFalse()
        ->and($facilityUser->hasPermission(Permission::RepairRepairsView))->toBeFalse()
        ->and($facilityUser->defaultDashboardRoute())->toBe('reporting.reports.index');
});

test('inactive user or user without role is denied all permissions', function () {
    $inactiveAdmin = User::factory()->withRole(UserRole::Admin)->inactive()->create();
    $rolelessUser = User::factory()->create();

    expect($inactiveAdmin->hasPermission(Permission::MonitoringDashboardView))->toBeFalse()
        ->and($rolelessUser->hasPermission(Permission::ReportingReportsView))->toBeFalse()
        ->and(RolePermissionMatrix::canAccessSubmodule($inactiveAdmin, 'users-and-access', 'notifications'))->toBeFalse();
});
