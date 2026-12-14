<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('sidebar renders all modules for admin', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $this->actingAs($admin);

    $html = Blade::render('<x-layouts.partials.dashboard-sidebar />');

    expect($html)
        ->toContain('Monitoring')
        ->toContain('Facility')
        ->toContain('Location &amp; Category')
        ->toContain('Reporting')
        ->toContain('Maintenance')
        ->toContain('Repair')
        ->toContain('Supporting')
        ->toContain('Users &amp; Access')
        ->toContain('User Addresses');
});

test('sidebar hides Users & Access user/role/address management for management and supervisor while keeping Notifications', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create();
    $this->actingAs($user);

    $html = Blade::render('<x-layouts.partials.dashboard-sidebar />');

    expect($html)
        ->toContain('Monitoring')
        ->toContain('Facility')
        ->toContain('Location &amp; Category')
        ->toContain('Reporting')
        ->toContain('Maintenance')
        ->toContain('Repair')
        ->toContain('Supporting')
        ->toContain('Notifications')
        ->not->toContain(route('users-and-access.users.index'))
        ->not->toContain(route('users-and-access.roles.index'))
        ->not->toContain(route('users-and-access.user-addresses.index'));
})->with([
    'management' => [UserRole::Management],
    'supervisor' => [UserRole::Supervisor],
]);

test('sidebar renders only repair, assignments/schedules, assigned reports, feedback, and notifications for technician', function () {
    $technician = User::factory()->withRole(UserRole::Technician)->create();
    $this->actingAs($technician);

    $html = Blade::render('<x-layouts.partials.dashboard-sidebar />');

    expect($html)
        ->toContain('Damage Reports')
        ->toContain('Assignments')
        ->toContain('Schedules')
        ->toContain('Repairs')
        ->toContain('Materials')
        ->toContain('Costs')
        ->toContain('Feedback')
        ->toContain('Notifications')
        ->not->toContain(route('monitoring-and-analytic.dashboard.index'))
        ->not->toContain('SLA Monitoring')
        ->not->toContain(route('facility.buildings.index'))
        ->not->toContain('Buildings')
        ->not->toContain('Location &amp; Category')
        ->not->toContain('Officers')
        ->not->toContain('Report Priorities')
        ->not->toContain('Announcements')
        ->not->toContain('Campaigns')
        ->not->toContain(route('users-and-access.users.index'));
});

test('sidebar renders buildings, damage reports, feedback, and notifications for facility user', function () {
    $facilityUser = User::factory()->withRole(UserRole::FacilityUser)->create();
    $this->actingAs($facilityUser);

    $html = Blade::render('<x-layouts.partials.dashboard-sidebar />');

    expect($html)
        ->toContain(route('facility.buildings.index'))
        ->toContain('Buildings')
        ->toContain('Damage Reports')
        ->toContain('Feedback')
        ->toContain('Notifications')
        ->not->toContain(route('monitoring-and-analytic.dashboard.index'))
        ->not->toContain('SLA Monitoring')
        ->not->toContain(route('facility.rooms.index'))
        ->not->toContain(route('facility.facilities.index'))
        ->not->toContain('Location &amp; Category')
        ->not->toContain('Report Priorities')
        ->not->toContain('Maintenance')
        ->not->toContain('Announcements')
        ->not->toContain('Campaigns')
        ->not->toContain(route('users-and-access.users.index'));
});

test('management and supervisor see read-only location & category pages without create/edit/delete buttons', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create();

    $response = $this->withoutVite()
        ->actingAs($user)
        ->get(route('location-and-category.locations.index'));

    $response->assertOk()
        ->assertDontSee('Tambah Lokasi');
})->with([
    'management' => [UserRole::Management],
    'supervisor' => [UserRole::Supervisor],
]);