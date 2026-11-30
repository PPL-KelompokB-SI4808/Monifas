<?php

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\Building;
use App\Models\DamageCategory;
use App\Models\Facility;
use App\Models\Location;
use App\Models\MaintenanceOfficer;
use App\Models\Repair;
use App\Models\Report;
use App\Models\ReportPriority;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('dashboard entry route redirects each role to its authorized home route', function (UserRole $role, string $expectedRoute) {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route($expectedRoute));
})->with([
    'admin' => [UserRole::Admin, 'monitoring-and-analytic.dashboard.index'],
    'management' => [UserRole::Management, 'monitoring-and-analytic.dashboard.index'],
    'supervisor' => [UserRole::Supervisor, 'monitoring-and-analytic.dashboard.index'],
    'technician' => [UserRole::Technician, 'repair.repairs.index'],
    'facility_user' => [UserRole::FacilityUser, 'reporting.reports.index'],
]);

test('facility user only sees their own reports and receives 403 for other reporters reports', function () {
    $reporterA = User::factory()->withRole(UserRole::FacilityUser)->create();
    $reporterB = User::factory()->withRole(UserRole::FacilityUser)->create();

    $ownReport = Report::factory()->create([
        'reporter_id' => $reporterA->id,
        'title' => 'Laporan Milik Sendiri A',
    ]);
    $otherReport = Report::factory()->create([
        'reporter_id' => $reporterB->id,
        'title' => 'Laporan Rahasia Milik B',
    ]);

    $this->withoutVite()
        ->actingAs($reporterA)
        ->get(route('reporting.reports.index'))
        ->assertOk()
        ->assertSee('Laporan Milik Sendiri A')
        ->assertDontSee('Laporan Rahasia Milik B');

    $this->withoutVite()
        ->actingAs($reporterA)
        ->get(route('reporting.reports.show', $ownReport))
        ->assertOk();

    $this->actingAs($reporterA)
        ->get(route('reporting.reports.show', $otherReport))
        ->assertForbidden();

    $this->actingAs($reporterA)
        ->get(route('reporting.reports.edit', $otherReport))
        ->assertForbidden();
});

test('technician only sees reports, assignments, and repairs belonging to their officer profile', function () {
    $techUserA = User::factory()->withRole(UserRole::Technician)->create();
    $techUserB = User::factory()->withRole(UserRole::Technician)->create();

    $officerA = MaintenanceOfficer::factory()->create(['user_id' => $techUserA->id]);
    $officerB = MaintenanceOfficer::factory()->create(['user_id' => $techUserB->id]);

    $location = Location::factory()->create();
    $building = Building::factory()->create(['location_id' => $location->id]);
    $facility = Facility::factory()->create(['location_id' => $location->id, 'building_id' => $building->id]);
    $priority = ReportPriority::factory()->high()->create();
    $damage = DamageCategory::factory()->create();

    $assignedReportA = Report::factory()->create([
        'title' => 'Kerusakan Tugas Teknisi A',
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_id' => $facility->id,
        'priority_id' => $priority->id,
        'damage_category_id' => $damage->id,
        'status' => ReportStatus::Assigned,
    ]);

    $assignedReportB = Report::factory()->create([
        'title' => 'Kerusakan Tugas Teknisi B',
        'location_id' => $location->id,
        'building_id' => $building->id,
        'facility_id' => $facility->id,
        'priority_id' => $priority->id,
        'damage_category_id' => $damage->id,
        'status' => ReportStatus::Assigned,
    ]);

    $assignmentA = Assignment::factory()->create([
        'report_id' => $assignedReportA->id,
        'officer_id' => $officerA->id,
    ]);

    $assignmentB = Assignment::factory()->create([
        'report_id' => $assignedReportB->id,
        'officer_id' => $officerB->id,
    ]);

    $repairA = Repair::create([
        'assignment_id' => $assignmentA->id,
        'report_id' => $assignedReportA->id,
        'facility_id' => $facility->id,
        'officer_id' => $officerA->id,
        'started_at' => now(),
        'technical_action' => 'Tindakan Teknisi A',
        'resulting_facility_condition' => 'baik',
        'status' => 'in_progress',
    ]);

    $repairB = Repair::create([
        'assignment_id' => $assignmentB->id,
        'report_id' => $assignedReportB->id,
        'facility_id' => $facility->id,
        'officer_id' => $officerB->id,
        'started_at' => now(),
        'technical_action' => 'Tindakan Teknisi B',
        'resulting_facility_condition' => 'baik',
        'status' => 'in_progress',
    ]);

    // Reports scoping
    $this->withoutVite()
        ->actingAs($techUserA)
        ->get(route('reporting.reports.index'))
        ->assertOk()
        ->assertSee('Kerusakan Tugas Teknisi A')
        ->assertDontSee('Kerusakan Tugas Teknisi B');

    $this->withoutVite()
        ->actingAs($techUserA)
        ->get(route('reporting.reports.show', $assignedReportA))
        ->assertOk();

    $this->actingAs($techUserA)
        ->get(route('reporting.reports.show', $assignedReportB))
        ->assertForbidden();

    // Assignments scoping
    $this->withoutVite()
        ->actingAs($techUserA)
        ->get(route('maintenance.assignments.index'))
        ->assertOk()
        ->assertSee($assignedReportA->ticket_number)
        ->assertDontSee($assignedReportB->ticket_number);

    $this->withoutVite()
        ->actingAs($techUserA)
        ->get(route('maintenance.assignments.show', $assignmentA))
        ->assertOk();

    $this->actingAs($techUserA)
        ->get(route('maintenance.assignments.show', $assignmentB))
        ->assertForbidden();

    // Repairs scoping
    $this->withoutVite()
        ->actingAs($techUserA)
        ->get(route('repair.repairs.index'))
        ->assertOk()
        ->assertViewHas('repairs', fn ($repairs) => $repairs->contains('id', $repairA->id) && ! $repairs->contains('id', $repairB->id));

    $this->actingAs($techUserA)
        ->put(route('repair.repairs.update', $repairB), [
            'technical_action' => 'Mengubah perbaikan orang lain',
        ])
        ->assertForbidden();
});
