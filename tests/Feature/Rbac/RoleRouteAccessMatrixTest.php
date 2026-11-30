<?php

use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Building;
use App\Models\DamageCategory;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\ReportPriority;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function rbacUser(UserRole $role): User
{
    return User::factory()->withRole($role)->create(['is_active' => true]);
}

test('guests are redirected to login across protected dashboard routes including fallback submodules', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('facility.buildings.index'))->assertRedirect(route('login'));
    $this->get(route('location-and-category.locations.index'))->assertRedirect(route('login'));
    $this->get(route('reporting.reports.index'))->assertRedirect(route('login'));
    $this->get(route('repair.repairs.index'))->assertRedirect(route('login'));
    $this->get('/dashboard/monitoring-and-analytic/sla-monitoring')->assertRedirect(route('login'));
    $this->get('/dashboard/maintenance/schedules')->assertRedirect(route('login'));
    $this->get('/dashboard/repair/costs')->assertRedirect(route('login'));
});

test('inactive admin user is blocked with 403 across protected routes', function () {
    $inactiveAdmin = User::factory()->withRole(UserRole::Admin)->inactive()->create();

    $this->actingAs($inactiveAdmin)->get(route('dashboard'))->assertForbidden();
    $this->actingAs($inactiveAdmin)->get(route('users-and-access.users.index'))->assertForbidden();
    $this->actingAs($inactiveAdmin)->get(route('users-and-access.notifications.index'))->assertForbidden();
});

test('admin can access users, roles, user-addresses, and location/category write routes', function () {
    $admin = rbacUser(UserRole::Admin);
    $location = Location::factory()->create();

    $this->withoutVite()->actingAs($admin)->get(route('users-and-access.users.index'))->assertOk();
    $this->withoutVite()->actingAs($admin)->get(route('users-and-access.roles.index'))->assertOk();
    $this->withoutVite()->actingAs($admin)->get(route('users-and-access.user-addresses.index'))->assertOk();
    $this->withoutVite()->actingAs($admin)->get(route('location-and-category.locations.create'))->assertOk();
    $this->withoutVite()->actingAs($admin)->get(route('location-and-category.locations.edit', $location))->assertOk();
});

test('management can manage operational modules but is read-only on location/categories and forbidden on users/roles', function () {
    $management = rbacUser(UserRole::Management);
    $location = Location::factory()->create();
    $facilityCategory = FacilityCategory::factory()->create();
    $damageCategory = DamageCategory::factory()->create();
    $building = Building::factory()->create(['location_id' => $location->id]);
    $priority = ReportPriority::factory()->high()->create();

    // Allowed operational modules (read & create forms)
    $this->withoutVite()->actingAs($management)->get(route('monitoring-and-analytic.dashboard.index'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('facility.buildings.index'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('facility.buildings.create'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('facility.buildings.edit', $building))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('reporting.report-priorities.index'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('reporting.report-priorities.edit', $priority))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('maintenance.officers.index'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('maintenance.assignments.index'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('repair.repairs.index'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('supporting.announcements.create'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('supporting.campaigns.create'))->assertOk();

    // Location & Category: Read-only allowed, Write forbidden
    $this->withoutVite()->actingAs($management)->get(route('location-and-category.locations.index'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('location-and-category.locations.show', $location))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('location-and-category.facility-categories.index'))->assertOk();
    $this->withoutVite()->actingAs($management)->get(route('location-and-category.damage-categories.index'))->assertOk();

    $this->actingAs($management)->get(route('location-and-category.locations.create'))->assertForbidden();
    $this->actingAs($management)->post(route('location-and-category.locations.store'), [])->assertForbidden();
    $this->actingAs($management)->delete(route('location-and-category.locations.destroy', $location))->assertForbidden();
    $this->actingAs($management)->patch(route('location-and-category.locations.toggle-status', $location))->assertForbidden();

    $this->actingAs($management)->get(route('location-and-category.facility-categories.create'))->assertForbidden();
    $this->actingAs($management)->delete(route('location-and-category.facility-categories.destroy', $facilityCategory))->assertForbidden();

    $this->actingAs($management)->get(route('location-and-category.damage-categories.create'))->assertForbidden();
    $this->actingAs($management)->delete(route('location-and-category.damage-categories.destroy', $damageCategory))->assertForbidden();

    // Users & Access (except notifications): Forbidden
    $this->actingAs($management)->get(route('users-and-access.users.index'))->assertForbidden();
    $this->actingAs($management)->get(route('users-and-access.roles.index'))->assertForbidden();
    $this->actingAs($management)->get(route('users-and-access.user-addresses.index'))->assertForbidden();
    $this->withoutVite()->actingAs($management)->get(route('users-and-access.notifications.index'))->assertOk();
});

test('supervisor has read-only access to location, categories, announcements, campaigns and is forbidden on users/roles', function () {
    $supervisor = rbacUser(UserRole::Supervisor);
    $location = Location::factory()->create();
    $announcement = Announcement::factory()->create();

    $this->withoutVite()->actingAs($supervisor)->get(route('facility.buildings.create'))->assertOk();
    $this->withoutVite()->actingAs($supervisor)->get(route('location-and-category.locations.index'))->assertOk();
    $this->actingAs($supervisor)->get(route('location-and-category.locations.create'))->assertForbidden();
    $this->actingAs($supervisor)->delete(route('location-and-category.locations.destroy', $location))->assertForbidden();

    $this->withoutVite()->actingAs($supervisor)->get(route('supporting.announcements.index'))->assertOk();
    $this->actingAs($supervisor)->get(route('supporting.announcements.create'))->assertForbidden();
    $this->actingAs($supervisor)->patch(route('supporting.announcements.archive', $announcement))->assertForbidden();

    $this->actingAs($supervisor)->get(route('users-and-access.users.index'))->assertForbidden();
    $this->actingAs($supervisor)->get(route('users-and-access.roles.index'))->assertForbidden();
});

test('technician and facility user are blocked from unauthorized modules and fallback pages', function () {
    $technician = rbacUser(UserRole::Technician);
    $facilityUser = rbacUser(UserRole::FacilityUser);

    // Technician blocked routes
    $this->actingAs($technician)->get(route('monitoring-and-analytic.dashboard.index'))->assertForbidden();
    $this->actingAs($technician)->get('/dashboard/monitoring-and-analytic/sla-monitoring')->assertForbidden();
    $this->actingAs($technician)->get(route('facility.buildings.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('location-and-category.locations.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('reporting.reports.create'))->assertForbidden();
    $this->actingAs($technician)->get(route('reporting.report-priorities.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('maintenance.officers.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('supporting.announcements.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('supporting.campaigns.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('users-and-access.users.index'))->assertForbidden();

    // Technician allowed routes
    $this->withoutVite()->actingAs($technician)->get(route('repair.repairs.index'))->assertOk();
    $this->withoutVite()->actingAs($technician)->get('/dashboard/maintenance/schedules')->assertOk();
    $this->withoutVite()->actingAs($technician)->get('/dashboard/repair/costs')->assertOk();

    // FacilityUser blocked routes
    $this->actingAs($facilityUser)->get(route('monitoring-and-analytic.dashboard.index'))->assertForbidden();
    $this->actingAs($facilityUser)->get(route('facility.buildings.index'))->assertForbidden();
    $this->actingAs($facilityUser)->get(route('location-and-category.locations.index'))->assertForbidden();
    $this->actingAs($facilityUser)->get(route('maintenance.assignments.index'))->assertForbidden();
    $this->actingAs($facilityUser)->get('/dashboard/maintenance/schedules')->assertForbidden();
    $this->actingAs($facilityUser)->get(route('repair.repairs.index'))->assertForbidden();
    $this->actingAs($facilityUser)->get('/dashboard/repair/costs')->assertForbidden();
    $this->actingAs($facilityUser)->get(route('supporting.announcements.index'))->assertForbidden();
    $this->actingAs($facilityUser)->get(route('supporting.campaigns.index'))->assertForbidden();
    $this->actingAs($facilityUser)->get(route('users-and-access.users.index'))->assertForbidden();

    // FacilityUser allowed routes
    $this->withoutVite()->actingAs($facilityUser)->get(route('reporting.reports.index'))->assertOk();
    $this->withoutVite()->actingAs($facilityUser)->get(route('reporting.reports.create'))->assertOk();
    $this->withoutVite()->actingAs($facilityUser)->get(route('supporting.feedback.index'))->assertOk();
    $this->withoutVite()->actingAs($facilityUser)->get(route('users-and-access.notifications.index'))->assertOk();
});
